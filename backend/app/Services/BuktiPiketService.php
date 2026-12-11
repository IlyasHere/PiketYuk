<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BuktiPiketService
{
    private function usesPostgres(): bool
    {
        return config('piketyuk.storage_driver') === 'pgsql';
    }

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
        if ($this->usesPostgres()) {
            $contents = @file_get_contents($photo->getPathname());
            if ($contents === false) {
                throw new RuntimeException('Foto bukti tidak dapat dibaca.');
            }
            DB::insert(
                "INSERT INTO piket_evidence (path, photo) VALUES (?, decode(?, 'hex'))",
                [$path, bin2hex($contents)],
            );

            return;
        }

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
        if ($this->mimeType($idJadwal, $path) === null) {
            return false;
        }

        return $this->usesPostgres()
            ? DB::table('piket_evidence')->where('path', $path)->exists()
            : Storage::disk('local')->exists($path);
    }

    public function readStream(string $path): mixed
    {
        if ($this->usesPostgres()) {
            $row = DB::selectOne("SELECT encode(photo, 'hex') AS photo FROM piket_evidence WHERE path = ?", [$path]);
            if ($row === null) {
                return false;
            }
            $stream = fopen('php://memory', 'w+b');
            if ($stream === false || fwrite($stream, hex2bin($row->photo)) === false) {
                throw new RuntimeException('Foto bukti tidak dapat dibaca.');
            }
            rewind($stream);

            return $stream;
        }

        return Storage::disk('local')->readStream($path);
    }

    public function remove(int $idJadwal, ?string $path): void
    {
        if ($this->mimeType($idJadwal, $path) === null) {
            return;
        }

        try {
            if ($this->usesPostgres()) {
                // Penghapusan lama sudah terjadi dalam transaksi jadwal; bukti baru ikut rollback.
                return;
            }
            $deleted = Storage::disk('local')->delete($path);
            if (! $deleted) {
                Log::warning('File bukti piket gagal dibersihkan.', ['id_jadwal' => $idJadwal, 'path' => $path]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
