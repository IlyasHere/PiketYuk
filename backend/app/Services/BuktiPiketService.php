<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BuktiPiketService
{
    public static function version(string $path): string
    {
        return hash('sha256', $path);
    }

    public function pathFor(int $idJadwal, UploadedFile $photo): string
    {
        $image = @getimagesize($photo->getPathname());
        $extension = match ($image[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            default => throw ValidationException::withMessages(['bukti_foto' => 'Bukti harus berupa foto JPG, JPEG, atau PNG yang valid.']),
        };

        return "bukti-piket/{$idJadwal}/".bin2hex(random_bytes(16)).".{$extension}";
    }

    public function store(string $path, UploadedFile $photo): void
    {
        $saved = Storage::disk('local')->putFileAs(dirname($path), $photo, basename($path), 'private');
        if ($saved !== $path) {
            throw new RuntimeException('Foto bukti tidak dapat disimpan.');
        }
    }

    public function mimeType(int $idJadwal, ?string $path): ?string
    {
        if ($path === null || ! preg_match("#\\Abukti-piket/{$idJadwal}/[0-9a-f]{32}\\.(jpg|png)\\z#", $path, $matches)) {
            return null;
        }

        return $matches[1] === 'jpg' ? 'image/jpeg' : 'image/png';
    }

    public function exists(int $idJadwal, ?string $path): bool
    {
        return $this->mimeType($idJadwal, $path) !== null && Storage::disk('local')->exists($path);
    }

    public function readStream(string $path): mixed
    {
        return Storage::disk('local')->readStream($path);
    }

    public function remove(int $idJadwal, ?string $path): void
    {
        if ($this->mimeType($idJadwal, $path) === null) {
            return;
        }

        try {
            if (! Storage::disk('local')->delete($path)) {
                Log::warning('File bukti piket gagal dibersihkan.', ['id_jadwal' => $idJadwal, 'path' => $path]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
