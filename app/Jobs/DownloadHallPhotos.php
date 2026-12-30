<?php

namespace App\Jobs;

use App\Services\ImgSubjService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DownloadHallPhotos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $subjId,
        public array $photoUrls,
    ) {}

    public function handle(ImgSubjService $imgSubjService): void
    {
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        foreach ($this->photoUrls as $photoUrl) {
            // пауза между скачиваниями: профиль запросов ближе к человеку,
            // меньше риска словить ограничение на стороне источника
            usleep(random_int(1_500_000, 3_000_000));

            $tempPath = $tempDir . '/' . uniqid('parser_') . '.jpg';

            try {
                $response = Http::timeout(30)
                    ->withOptions([
                        // картинки качаем напрямую с сервера: пустая строка
                        // запрещает Guzzle использовать прокси (в т.ч. из окружения).
                        // Если когда-нибудь понадобится прокси — вписать адрес в PARSER_PROXY
                        'proxy' => config('services.parser_proxy', ''),
                        // страховка от IPv6-таймаутов на сервере
                        'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                        'connect_timeout' => 10,
                    ])
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
                            . 'AppleWebKit/537.36 (KHTML, like Gecko) '
                            . 'Chrome/120.0.0.0 Safari/537.36',
                    ])
                    ->get($photoUrl);

                if (!$response->successful()) {
                    Log::channel('error_file')->error('HTTP ошибка при скачивании фото', [
                        'url' => $photoUrl,
                        'status' => $response->status(),
                        'subj_id' => $this->subjId,
                    ]);
                    continue;
                }

                $photoData = $response->body();

                if (empty($photoData)) {
                    Log::channel('error_file')->error('Пустой ответ при скачивании фото', [
                        'url' => $photoUrl,
                        'subj_id' => $this->subjId,
                    ]);
                    continue;
                }

                file_put_contents($tempPath, $photoData);

                $uploadedFile = new UploadedFile(
                    $tempPath,
                    basename($photoUrl),
                    'image/jpeg',
                    null,
                    true
                );

                $fakeRequest = new Request();
                $fakeRequest->files->set('img', $uploadedFile);

                $result = $imgSubjService->ImgSubjStore($fakeRequest, $this->subjId);

                if ($result === null) {
                    Log::channel('error_file')->error('Сервис вернул null', [
                        'url' => $photoUrl,
                        'subj_id' => $this->subjId,
                    ]);
                }
            } catch (\Exception $e) {
                Log::channel('error_file')->error('Ошибка загрузки фото', [
                    'url' => $photoUrl,
                    'subj_id' => $this->subjId,
                    'error' => $e->getMessage(),
                ]);
            } finally {
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }
            }
        }
    }
}
