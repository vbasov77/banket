<?php

namespace App\Console\Commands;

use App\Repositories\ImgBanRepository;
use App\Services\ImgBanSubjService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ClearOrphanedImages extends Command
{
    protected $signature   = 'images:clear-orphans
                            {--dry-run : Только показать, что будет удалено}
                            {--pause=300 : Пауза между удалениями, мс}
                            {--batch=50 : Сколько удалять между отчётами о прогрессе}';

    protected $description = 'Удаляет фото с imageban, которых нет в базе';

    public function handle(ImgBanSubjService $service, ImgBanRepository $repo): int
    {
        // 1. Собираем все ID с imageban (свой существующий метод)
        $this->info('Получаю список ID с imageban...');
        $imageBan = $service->getAllImageBanIds();

        if ($imageBan === null) {
            $this->error('Не удалось получить список ID с imageban — смотрите лог error_file');
            return self::FAILURE;
        }

        $this->info('Получено ID с imageban: ' . count($imageBan));

        // 2. Собираем ID из базы — все в строки, иначе array_diff соврёт
        $ids = DB::table('img_ban_subj')
            ->select('big_id AS photo_id')->whereNotNull('big_id')
            ->union(DB::table('img_ban_subj')->select('small_id AS photo_id')->whereNotNull('small_id'))
            ->union(DB::table('performer_photos')->select('small_id AS photo_id')->whereNotNull('small_id'))
            ->union(DB::table('performer_photos')->select('big_id AS photo_id')->whereNotNull('big_id'))
            ->union(DB::table('performer_avatars')->select('small_id AS photo_id')->whereNotNull('small_id'))
            ->union(DB::table('img_obj')->select('photo_id')->whereNotNull('photo_id'))
            ->pluck('photo_id')
            ->map(fn ($v) => (string) $v)
            ->all();

        $this->info('ID в базе: ' . count($ids));

        // 3. Сироты
        $orphans = array_values(array_diff($imageBan, $ids));
        $total   = count($orphans);

        if ($total === 0) {
            $this->info('База чистая, удалять нечего.');
            return self::SUCCESS;
        }

        $this->info("Сирот найдено: {$total}");

        if ($this->option('dry-run')) {
            $this->table(['№', 'ID'], collect($orphans)->take(50)->map(fn ($id, $i) => [$i + 1, $id])->all());
            if ($total > 50) {
                $this->line('... и ещё ' . ($total - 50));
            }
            return self::SUCCESS;
        }

        if (!$this->confirm("Удалить {$total} фото с imageban?", true)) {
            $this->line('Отменено.');
            return self::SUCCESS;
        }

        // 4. Удаляем
        $pause  = (int) $this->option('pause');
        $batch  = (int) $this->option('batch');
        $failed = [];

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($orphans as $i => $id) {
            try {
                $repo->delete((string) $id);
            } catch (Throwable $e) {
                $failed[$id] = $e->getMessage();
                report($e);
            }

            $bar->advance();
            usleep($pause);

            if (($i + 1) % $batch === 0) {
                $bar->clear();
                $this->line('  Удалено: ' . ($i + 1) . " из {$total}, ошибок: " . count($failed));
                $bar->display();
            }
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Готово. Удалено: " . ($total - count($failed)) . ", ошибок: " . count($failed));

        if ($failed) {
            $this->warn('Не удалены (смотрите подробности в логе):');
            foreach (array_slice($failed, 0, 20, true) as $id => $msg) {
                $this->line("  {$id}: {$msg}");
            }
        }

        return self::SUCCESS;
    }
}
