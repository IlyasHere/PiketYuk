<?php

namespace App\Console\Commands;

use App\Services\JsonStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;

class InitializeJsonData extends Command
{
    protected $signature = 'piketyuk:initialize-data';

    protected $description = 'Isi file JSON aktif yang belum ada dari data awal PiketYuk';

    public function handle(JsonStorageService $storage): int
    {
        try {
            $created = $storage->initializeFromSeeds(
                storage_path('app/seeds'),
                fn (string $email): string => $this->askPasswordHash($email),
            );
        } catch (RuntimeException|InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($created === []) {
            $this->info('Semua file data aktif sudah tersedia.');
        } else {
            $this->info('File data aktif dibuat: '.implode('.json, ', $created).'.json');
        }

        return self::SUCCESS;
    }

    private function askPasswordHash(string $email): string
    {
        if (! $this->input->isInteractive()) {
            throw new RuntimeException('Jalankan perintah secara interaktif untuk menetapkan kata sandi akun awal.');
        }

        $password = $this->secret("Kata sandi untuk {$email}", false);
        if (! is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException('Kata sandi harus memiliki minimal 8 karakter dan maksimal 72 byte.');
        }

        if ($password !== $this->secret("Ulangi kata sandi untuk {$email}", false)) {
            throw new InvalidArgumentException('Konfirmasi kata sandi tidak cocok.');
        }

        return Hash::make($password);
    }
}
