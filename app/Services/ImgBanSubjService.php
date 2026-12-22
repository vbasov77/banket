<?php


namespace App\Services;


use App\Models\ImgBanSubj;
use App\Models\ImgObj;
use App\Models\Performer;
use App\Models\PerformerPhoto;
use App\Repositories\ImgBanRepository;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImgBanSubjService extends Service
{
    protected ImgBanRepository $imgBanRepository;

    /**
     * @param ImgBanRepository $imgBanRepository
     */
    public function __construct(ImgBanRepository $imgBanRepository)
    {
        $this->imgBanRepository = $imgBanRepository;
    }


    public function createInImgBan(Request $request, int $const)
    {
        $resizeImage = $this->compressImageIfLarge($const, $request->file('img'));
        $img = $resizeImage['path'];
        $image = __DIR__ . "/../../public/" . $img;
        $uploadedFile = $this->getFile($image);
        $imgPath = $this->imgBanRepository->upload($uploadedFile);
        unlink($image);

        return $imgPath;
    }

    /**
     * @param string $file
     * @return UploadedFile
     */
    public function getFile(string $file): UploadedFile
    {
        return new UploadedFile(
            $file, // полный путь к файлу
            basename($file), // имя файла
            mime_content_type($file), // MIME‑тип
            null, // размер (можно оставить null — определится автоматически)
            true // флаг валидности файла
        );
    }

    public function compressImageIfLarge(int $const, UploadedFile $file): array
    {
        $path = 'resized/';
        $quality = 97;

        try {
            if (!$file->isValid()) {
                throw new \Exception('Файл не прошёл валидацию загрузки');
            }

            $manager = new ImageManager(new Driver());
            $image = $manager->read($file->getPathname());

            // Ресайз
            if ($image->width() > $const) {
                $newWidth = $const;
                $newHeight = (int)($newWidth * $image->height() / $image->width());
                $image->resize($newWidth, $newHeight);
            }

            $format = strtolower($file->extension());
            if (!in_array($format, ['jpg', 'jpeg', 'png', 'webp'])) {
                $format = 'jpg';
            }

            // Кодирование
            if (in_array($format, ['jpg', 'jpeg'])) {
                $encodedImage = $image->toJpeg($quality);
                $format = 'jpg';
            } elseif ($format === 'png') {
                $encodedImage = $image->toPng(6);
            } elseif ($format === 'webp') {
                $encodedImage = $image->toWebp($quality);
            } else {
                $encodedImage = $image->toJpeg($quality);
                $format = 'jpg';
            }

            // Сохранение
            $filename = md5(uniqid() . $file->getClientOriginalName()) . '.' . $format;
            $fullPath = $path . $filename;
            $publicFullPath = public_path($fullPath);

            $directory = dirname($publicFullPath);
            if (!is_dir($directory)) {
                if (!mkdir($directory, 0755, true)) {
                    throw new \Exception('Не удалось создать директорию: ' . $directory);
                }
            }

            $bytesWritten = file_put_contents($publicFullPath, (string)$encodedImage);
            if ($bytesWritten === false) {
                throw new \Exception('Ошибка записи файла на диск');
            }

            $fileSize = filesize($publicFullPath);
            if ($fileSize === false) {
                throw new \Exception('Не удалось получить размер файла');
            }

            return [
                'success' => true,
                'path' => $fullPath,
                'size' => $fileSize,
                'error' => null,
            ];
        } catch (\InvalidArgumentException $e) {
            Log::channel('error_file')->error('Invalid image format: ' . $e->getMessage(), [
                'file_name' => $file->getClientOriginalName(),
            ]);
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Неподдерживаемый формат изображения'];
        } catch (\RuntimeException $e) {
            Log::channel('error_file')->error('Image processing error: ' . $e->getMessage(), [
                'file_name' => $file->getClientOriginalName(),
            ]);
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Ошибка обработки изображения'];
        } catch (\Exception $e) {
            Log::channel('error_file')->error('Unexpected error: ' . $e->getMessage(), [
                'file_name' => $file->getClientOriginalName() ?? 'unknown',
            ]);
            return ['success' => false, 'path' => null, 'size' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * @param int $id
     * @return bool
     * @throws \Exception
     */
    public function deleteById(int $id): bool
    {
        try {
            $imgSubj = $this->imgBanRepository->findById($id);

            if (!$imgSubj) {
                return false;
            }

            $this->imgBanRepository->delete($imgSubj->big_id);
            $this->imgBanRepository->delete($imgSubj->small_id);

            $result = ImgBanSubj::where('id', $id)->delete();
            return $result > 0;
        } catch (QueryException $e) {
            Log::channel('error_file')->error(
                'SQL ошибка в ImgSubjRepository@deleteById: ' . $e->getMessage(),
                [
                    'img_subj_id' => $id,
                    'exception_class' => get_class($e)
                ]
            );
            throw $e;
        } catch (\Exception $e) {
            Log::channel('error_file')->error(
                'Ошибка в ImgSubjRepository@deleteById: ' . $e->getMessage(),
                [
                    'img_subj_id' => $id,
                    'exception_class' => get_class($e),

                ]
            );
            throw $e;
        }
    }

    public function destroyWithProfile(int $userId): void
    {
        // 1. Собираем ID картинок для очистки хранилища (imgBanRepository)
        $imageIdsToDelete = collect();

        $imageIdsToDelete->push(
            ImgObj::whereHas('obj', fn($q) => $q->where('user_id', $userId))
                ->pluck('photo_id')
        );

        $imageIdsToDelete->push(
            ImgBanSubj::whereHas('subject.obj', fn($q) => $q->where('user_id', $userId))
                ->whereNotNull('big_id')
                ->pluck('big_id')
        );

        $imageIdsToDelete->push(
            ImgBanSubj::whereHas('subject.obj', fn($q) => $q->where('user_id', $userId))
                ->whereNotNull('small_id')
                ->pluck('small_id')
        );

        // Сюда можно добавить big_id/small_id из performer_photos, если они хранят ID картинок
        $performerIds = Performer::where('user_id', $userId)->pluck('id');
        if ($performerIds->isNotEmpty()) {
            $imageIdsToDelete->push(
                PerformerPhoto::whereIn('performer_id', $performerIds)
                    ->whereNotNull('big_id')
                    ->pluck('big_id')
            );
            $imageIdsToDelete->push(
                PerformerPhoto::whereIn('performer_id', $performerIds)
                    ->whereNotNull('small_id')
                    ->pluck('small_id')
            );
        }

        $allImageIds = $imageIdsToDelete->flatten()->filter()->toArray();

        // 2. Удаляем строки из performer_photos одним запросом
        if ($performerIds->isNotEmpty()) {
            PerformerPhoto::whereIn('performer_id', $performerIds)->delete();
        }

        // 3. Очищаем хранилище картинок (цикл нужен только здесь)
        foreach ($allImageIds as $index => $id) {
            if ($index > 0 && $index % 10 === 0) {
                usleep(200000);
            }
            $this->imgBanRepository->delete($id);
        }
    }

    public function getAllImageBanIds()
    {
        $token = config('services.imageban.client_secret');

        if (empty($token)) {
            Log::channel('error_file')->error('CLIENT_ID не найден в конфигурации (services.php)');
            return null;
        }

        $allIds = [];
        $page = 1;
        $limit = 50;

        try {
            do {
                $response = Http::withHeaders([
                    'Authorization' => 'TOKEN ' . $token,
                ])
                    ->timeout(20)
                    ->retry(2, 500)
                    ->get("https://api.imageban.ru/v1/account/me/images/ids/{$page}");

                if (!$response->successful()) {
                    Log::channel('error_file')->error('HTTP ошибка при получении ID', [
                        'page'   => $page,
                        'status' => $response->status(),
                        'body'   => mb_substr($response->body(), 0, 500),
                    ]);
                    return null;
                }

                $data = $response->json();

                if (!isset($data['success']) || $data['success'] !== true || !isset($data['data'])) {
                    Log::channel('error_file')->error('Ошибка логики API при получении ID', [
                        'page'    => $page,
                        'message' => $data['error']['message'] ?? 'Неизвестная ошибка ответа API',
                    ]);
                    return null;
                }

                $idsPage = $data['data'];

                if (empty($idsPage)) {
                    break;
                }

                // Нормализация: если API вернул объекты, а не строки — вытаскиваем id
                $idsPage = array_filter(array_map(function ($item) {
                    return is_array($item) ? ($item['id'] ?? $item['image'] ?? null) : $item;
                }, $idsPage));

                $allIds = array_merge($allIds, $idsPage);

                if (count($idsPage) < $limit) {
                    break;
                }

                $page++;
                usleep(200000);

            } while (true);

            return $allIds;

        } catch (\Throwable $e) {
            Log::channel('error_file')->error('Исключение при сборе ID фото', [
                'message' => $e->getMessage(),
                'page'    => $page,
            ]);
            return null;
        }
    }

    /**
     * Удаление всех фото объекта и его субъектов через API imageban
     */
    public function destroyObjImages(int $objId): void
    {
        $ids = collect();

        // photo_id из img_obj — фото самого объекта
        $ids->push(
            ImgObj::where('obj_id', $objId)
                ->whereNotNull('photo_id')
                ->pluck('photo_id')
        );

        // big_id из img_ban_subj — большие фото субъектов
        $ids->push(
            ImgBanSubj::whereHas('subject', fn($q) => $q->where('obj_id', $objId))
                ->whereNotNull('big_id')
                ->pluck('big_id')
        );

        // small_id из img_ban_subj — малые фото субъектов
        $ids->push(
            ImgBanSubj::whereHas('subject', fn($q) => $q->where('obj_id', $objId))
                ->whereNotNull('small_id')
                ->pluck('small_id')
        );

        $photoIds = $ids->flatten()->filter()->unique()->toArray();

        $this->imgBanRepository->cycleDel($photoIds);

    }

}
