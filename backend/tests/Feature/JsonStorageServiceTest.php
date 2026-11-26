<?php

namespace Tests\Feature;

use App\Services\JsonStorageService;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class JsonStorageServiceTest extends TestCase
{
    private string $temporary;
    private string $dataDirectory;
    private JsonStorageService $storage;

    protected function setUp(): void
    {
        parent::setUp();

        config(['hashing.bcrypt.rounds' => 4]);
        $this->temporary = sys_get_temp_dir().'/piketyuk-'.bin2hex(random_bytes(8));
        mkdir($this->temporary, 0700);
        $this->dataDirectory = $this->temporary.'/data';
        $this->storage = new JsonStorageService($this->dataDirectory);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->temporary);

        parent::tearDown();
    }

    public function test_initialization_creates_valid_data_and_only_restores_missing_files(): void
    {
        $password = bin2hex(random_bytes(12));

        $this->assertSame(
            ['penghuni', 'tugas', 'users', 'jadwal'],
            $this->storage->initializeFromSeeds(storage_path('app/seeds'), fn () => Hash::make($password)),
        );

        $user = $this->storage->find('users', 2);
        $schedule = $this->storage->find('jadwal', 1);
        $this->assertSame('penghuni', $user['role']);
        $this->assertTrue(Hash::check($password, $user['password']));
        $this->assertSame($user['id_penghuni'], $schedule['id_penghuni']);
        $this->assertSame('pengelola', $this->storage->find('users', $schedule['created_by'])['role']);
        $this->assertNotNull($this->storage->find('tugas', $schedule['id_tugas']));
        $this->assertNotSame($user['password'], json_decode(file_get_contents(storage_path('app/seeds/users.json')), true)['records'][1]['password']);

        $this->storage->update('penghuni', 1, ['nomor_kamar' => '10']);
        $original = file_get_contents($this->dataDirectory.'/penghuni.json');
        $activeUsers = file_get_contents($this->dataDirectory.'/users.json');
        unlink($this->dataDirectory.'/jadwal.json');

        $passwordCallback = fn () => throw new RuntimeException('Akun aktif tidak boleh disalin ulang.');
        $this->assertSame(['jadwal'], $this->storage->initializeFromSeeds(storage_path('app/seeds'), $passwordCallback));
        $this->assertSame([], $this->storage->initializeFromSeeds(storage_path('app/seeds'), $passwordCallback));
        $this->assertSame($original, file_get_contents($this->dataDirectory.'/penghuni.json'));
        $this->assertSame($activeUsers, file_get_contents($this->dataDirectory.'/users.json'));
    }

    public function test_create_update_delete_and_id_allocation(): void
    {
        $this->initialize();

        $attributes = [
            'nama_penghuni' => 'Penghuni Uji',
            'nomor_kamar' => '03',
            'nomor_telepon' => '080000000003',
        ];
        $record = $this->storage->create('penghuni', $attributes + ['id_penghuni' => 900]);
        $this->assertSame(3, $record['id_penghuni']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $record['created_at']);
        $this->assertSame($record, $this->storage->find('penghuni', 3));
        $this->assertCount(3, $this->storage->all('penghuni'));

        $updated = $this->storage->update('penghuni', 3, [
            'id_penghuni' => 90, 'created_at' => 'diubah', 'nomor_kamar' => '04',
        ]);
        $this->assertSame('04', $updated['nomor_kamar']);
        $this->assertSame(3, $updated['id_penghuni']);
        $this->assertSame($record['created_at'], $updated['created_at']);
        $this->assertTrue($this->storage->delete('penghuni', 3));
        $this->assertFalse($this->storage->delete('penghuni', 3));
        $this->assertNull($this->storage->find('penghuni', 3));
        $this->assertNull($this->storage->update('penghuni', 3, ['nomor_kamar' => '05']));
        $this->assertSame(4, $this->storage->create('penghuni', $attributes)['id_penghuni']);
    }

    public function test_invalid_relations_and_duplicate_email_leave_active_files_intact(): void
    {
        $this->initialize();
        $users = file_get_contents($this->dataDirectory.'/users.json');
        $tasks = file_get_contents($this->dataDirectory.'/tugas.json');
        $schedule = file_get_contents($this->dataDirectory.'/jadwal.json');

        foreach ([
            fn () => $this->storage->update('users', 2, ['email' => ' PENGELOLA@EXAMPLE.TEST ']),
            fn () => $this->storage->update('users', 2, ['password' => 'nilai-tanpa-hash']),
            fn () => $this->storage->delete('penghuni', 1),
            fn () => $this->storage->delete('tugas', 1),
            fn () => $this->storage->update('jadwal', 1, ['id_penghuni' => 900]),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Operasi dengan data tidak valid seharusnya ditolak.');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        }

        $this->assertSame($users, file_get_contents($this->dataDirectory.'/users.json'));
        $this->assertSame($tasks, file_get_contents($this->dataDirectory.'/tugas.json'));
        $this->assertSame($schedule, file_get_contents($this->dataDirectory.'/jadwal.json'));

        $updated = $this->storage->update('jadwal', 1, ['created_by' => 2, 'status_pengerjaan' => 'sedang_dikerjakan']);
        $this->assertSame(1, $updated['created_by']);
        $this->assertSame('sedang_dikerjakan', $updated['status_pengerjaan']);
    }

    public function test_missing_file_is_reported(): void
    {
        mkdir($this->dataDirectory);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('File JSON tidak ditemukan');
        $this->storage->all('tugas');
    }

    public function test_corrupted_file_is_reported_and_preserved(): void
    {
        $this->initialize();

        $path = $this->dataDirectory.'/tugas.json';
        foreach (['{"records":', '{"next_id":0,"records":[]}', '{"next_id":3,"records":{}}'] as $invalid) {
            file_put_contents($path, $invalid);
            try {
                $this->storage->delete('tugas', 1);
                $this->fail('Operasi pada file rusak seharusnya ditolak.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('File JSON tidak valid', $exception->getMessage());
            }
            $this->assertSame($invalid, file_get_contents($path));
        }
    }

    public function test_concurrent_writers_allocate_distinct_ids_without_losing_records(): void
    {
        $this->initialize();
        $writer = <<<'SCRIPT'
            require 'vendor/autoload.php';
            $storage = new App\Services\JsonStorageService($argv[1]);
            for ($index = 0; $index < 10; $index++) {
                $storage->create('tugas', [
                    'nama_tugas' => "Tugas {$argv[2]} {$index}",
                    'deskripsi_tugas' => 'Dibuat pada uji penulisan bersamaan.',
                    'lokasi_tugas' => 'Lorong',
                ]);
                usleep(2000);
            }
            SCRIPT;
        $first = new Process([PHP_BINARY, '-r', $writer, $this->dataDirectory, 'A'], base_path());
        $second = new Process([PHP_BINARY, '-r', $writer, $this->dataDirectory, 'B'], base_path());

        try {
            $first->start();
            $second->start();
            foreach ([$first, $second] as $process) {
                $this->assertSame(0, $process->wait(), $process->getErrorOutput());
            }
        } finally {
            $first->stop();
            $second->stop();
        }

        $records = $this->storage->all('tugas');
        $this->assertSame(range(1, 22), array_column($records, 'id_tugas'));
        $this->assertCount(22, array_unique(array_column($records, 'nama_tugas')));
        $this->assertSame([], glob($this->dataDirectory.'/.json-*'));
    }

    public function test_artisan_uses_hidden_password_prompts_and_skips_them_when_repeated(): void
    {
        $seeds = storage_path('app/seeds');
        $this->app->useStoragePath($this->temporary);
        (new Filesystem)->copyDirectory($seeds, storage_path('app/seeds'));
        $pengelolaPassword = bin2hex(random_bytes(12));
        $penghuniPassword = bin2hex(random_bytes(12));
        $command = new CommandTester(Artisan::all()['piketyuk:initialize-data']);

        $this->assertSame(1, $command->execute([], ['interactive' => false]));
        $this->assertFileDoesNotExist(storage_path('app/data/users.json'));

        $command->setInputs([$pengelolaPassword, $pengelolaPassword, $penghuniPassword, $penghuniPassword]);
        $this->assertSame(0, $command->execute([], ['interactive' => true]), $command->getDisplay());
        $this->assertStringNotContainsString($pengelolaPassword, $command->getDisplay());
        $this->assertStringNotContainsString($penghuniPassword, $command->getDisplay());

        $storage = new JsonStorageService;
        $this->assertTrue(Hash::check($pengelolaPassword, $storage->find('users', 1)['password']));
        $this->assertTrue(Hash::check($penghuniPassword, $storage->find('users', 2)['password']));

        $this->assertSame(0, $command->execute([], ['interactive' => false]));
        $this->assertStringContainsString('Semua file data aktif sudah tersedia.', $command->getDisplay());
    }

    private function initialize(): void
    {
        $this->storage->initializeFromSeeds(
            storage_path('app/seeds'),
            fn () => Hash::make(bin2hex(random_bytes(12))),
        );
    }
}
