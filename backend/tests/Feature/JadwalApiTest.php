<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Symfony\Component\Process\Process;

class JadwalApiTest extends CrudApiTestCase
{
    private const VALID = ['id_penghuni' => 1, 'id_tugas' => 2, 'tanggal_piket' => '2026-12-07'];

    public function test_pengelola_can_create_read_update_and_delete_a_schedule_with_related_data(): void
    {
        $this->asPengelola();

        $this->getJson('/api/jadwal')->assertOk()->assertJsonCount(2, 'data');
        $created = $this->postJson('/api/jadwal', self::VALID)->assertCreated()
            ->assertJsonPath('data.created_by', 1)
            ->assertJsonPath('data.status_pengerjaan', 'belum_dikerjakan')
            ->assertJsonPath('data.penghuni.nama_penghuni', 'Rani Contoh')
            ->assertJsonPath('data.tugas.nama_tugas', 'Bersihkan dapur')
            ->assertJsonPath('data.pengelola.nama', 'Pengelola Contoh')
            ->assertJsonMissingPath('data.pengelola.password')
            ->assertJsonMissingPath('data.pengelola.email')
            ->assertJsonMissingPath('data.penghuni.nomor_telepon')
            ->json('data');
        $url = '/api/jadwal/'.$created['id_jadwal'];
        $stored = $this->storage->find('jadwal', $created['id_jadwal']);
        $this->assertSame($stored, Arr::except($created, ['penghuni', 'tugas', 'pengelola']));

        $this->getJson($url)->assertOk()->assertJsonPath('data.tugas.id_tugas', 2);
        $this->putJson($url, ['id_tugas' => 1] + self::VALID)->assertOk()
            ->assertJsonPath('data.id_tugas', 1)->assertJsonPath('data.tugas.id_tugas', 1)
            ->assertJsonPath('data.created_by', $created['created_by'])
            ->assertJsonPath('data.created_at', $created['created_at'])
            ->assertJsonPath('data.status_pengerjaan', 'belum_dikerjakan');
        $this->deleteJson($url)->assertOk()->assertJsonPath('data', null);
        $this->getJson($url)->assertNotFound();
        $this->assertCount(2, $this->storage->all('jadwal'));
    }

    public function test_invalid_dates_ids_and_server_managed_fields_are_rejected(): void
    {
        $this->asPengelola();
        $this->postJson('/api/jadwal', ['tanggal_piket' => '2026-02-30'] + self::VALID)
            ->assertUnprocessable()->assertJsonValidationErrors('tanggal_piket');
        $this->postJson('/api/jadwal', ['tanggal_piket' => '0000-01-01'] + self::VALID)
            ->assertUnprocessable()->assertJsonValidationErrors('tanggal_piket');
        $this->postJson('/api/jadwal', ['id_penghuni' => true, 'id_tugas' => '1'] + self::VALID)
            ->assertUnprocessable()->assertJsonValidationErrors(['id_penghuni', 'id_tugas']);
        $invalidReferences = ['id_penghuni' => 999, 'id_tugas' => 999] + self::VALID;
        $this->postJson('/api/jadwal', $invalidReferences)
            ->assertUnprocessable()->assertJsonValidationErrors(['id_penghuni', 'id_tugas']);
        $this->putJson('/api/jadwal/1', $invalidReferences)
            ->assertUnprocessable()->assertJsonValidationErrors(['id_penghuni', 'id_tugas']);
        $this->postJson('/api/jadwal', self::VALID + ['created_by' => 2, 'status_pengerjaan' => 'selesai'])
            ->assertUnprocessable()->assertJsonValidationErrors(['created_by', 'status_pengerjaan']);
        $this->putJson('/api/jadwal/1', self::VALID + ['created_at' => '2026-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('created_at');
        $this->putJson('/api/jadwal/1', self::VALID + ['status_pengerjaan' => 'selesai', 'bukti_foto' => 'foto.png'])
            ->assertUnprocessable()->assertJsonValidationErrors(['status_pengerjaan', 'bukti_foto']);
        $this->getJson('/api/jadwal/999')->assertNotFound();
        $this->putJson('/api/jadwal/999', self::VALID)->assertNotFound();
        $this->deleteJson('/api/jadwal/999')->assertNotFound();
        $this->assertCount(2, $this->storage->all('jadwal'));
        $this->assertSame(1, $this->storage->find('jadwal', 1)['created_by']);
    }

    public function test_resident_can_only_read_own_schedule(): void
    {
        $writes = [['POST', '/api/jadwal'], ['PUT', '/api/jadwal/1'], ['DELETE', '/api/jadwal/1']];
        $protected = [['GET', '/api/jadwal'], ['GET', '/api/jadwal/1']];
        foreach ([...$writes, ...$protected] as [$method, $path]) {
            $this->json($method, $path)->assertUnauthorized();
        }

        $this->asPenghuni();
        foreach ($writes as [$method, $path]) {
            $this->json($method, $path, self::VALID)->assertForbidden();
        }
        $this->getJson('/api/jadwal')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_jadwal', 1);
        $this->getJson('/api/jadwal/1')->assertOk();
        $this->getJson('/api/jadwal/2')->assertNotFound();
    }

    public function test_duplicate_schedule_and_a_second_schedule_in_the_same_week_are_rejected(): void
    {
        $this->asPengelola();
        $this->postJson('/api/jadwal', ['id_tugas' => 1, 'tanggal_piket' => '2026-12-05'] + self::VALID)
            ->assertConflict()->assertJsonPath('message', 'Jadwal untuk penghuni, tugas, dan periode tersebut sudah ada.');
        $this->postJson('/api/jadwal', ['tanggal_piket' => '2026-12-06'] + self::VALID)
            ->assertConflict()->assertJsonPath('message', 'Penghuni sudah memiliki jadwal piket pada minggu tersebut (Senin–Minggu).');

        $created = $this->postJson('/api/jadwal', self::VALID)->assertCreated()->json('data');
        $url = '/api/jadwal/'.$created['id_jadwal'];
        $this->putJson($url, ['tanggal_piket' => '2026-12-13'] + self::VALID)
            ->assertOk()->assertJsonPath('data.tanggal_piket', '2026-12-07');
        $this->putJson($url, ['tanggal_piket' => '2026-12-06'] + self::VALID)->assertConflict();
        $this->assertSame('2026-12-07', $this->storage->find('jadwal', $created['id_jadwal'])['tanggal_piket']);

        $this->postJson('/api/jadwal', ['id_penghuni' => 2] + self::VALID)->assertCreated();
        $this->putJson($url, ['id_penghuni' => 2, 'tanggal_piket' => '2026-12-12'] + self::VALID)->assertConflict();
        $this->assertCount(4, $this->storage->all('jadwal'));
    }

    public function test_week_uses_monday_to_sunday_even_across_calendar_years(): void
    {
        $this->asPengelola();
        $this->postJson('/api/jadwal', ['tanggal_piket' => '2026-12-31'] + self::VALID)
            ->assertCreated()->assertJsonPath('data.tanggal_piket', '2026-12-28');
        $this->postJson('/api/jadwal', ['tanggal_piket' => '2027-01-03'] + self::VALID)->assertConflict();
        $this->postJson('/api/jadwal', ['tanggal_piket' => '2027-01-04'] + self::VALID)->assertCreated();
    }

    public function test_removed_start_endpoint_does_not_change_schedules(): void
    {
        $url = '/api/jadwal/1';
        $before = $this->storage->find('jadwal', 1);

        $this->asPenghuni();
        $this->patchJson($url.'/status', ['status_pengerjaan' => 'selesai'])->assertNotFound();

        $this->asPengelola();
        $this->patchJson($url.'/status', ['status_pengerjaan' => 'selesai'])->assertNotFound();
        $this->assertSame($before, $this->storage->find('jadwal', 1));
    }

    public function test_legacy_work_in_progress_is_read_as_unfinished_and_normalized_on_update(): void
    {
        $legacy = $this->storage->update('jadwal', 2, ['status_pengerjaan' => 'sedang_dikerjakan']);
        $other = $this->storage->find('jadwal', 1);
        $this->asPengelola();

        $this->getJson('/api/jadwal/2')->assertOk()->assertJsonPath('data.status_pengerjaan', 'belum_dikerjakan');
        $this->assertSame($legacy, $this->storage->find('jadwal', 2));

        $this->putJson('/api/jadwal/2', [
            'id_penghuni' => 2, 'id_tugas' => 2, 'tanggal_piket' => '2026-11-24',
        ])->assertOk()->assertJsonPath('data.status_pengerjaan', 'belum_dikerjakan');
        $updated = $this->storage->find('jadwal', 2);
        $this->assertSame('belum_dikerjakan', $updated['status_pengerjaan']);
        $this->assertSame(
            Arr::except($legacy, ['tanggal_piket', 'status_pengerjaan', 'updated_at']),
            Arr::except($updated, ['tanggal_piket', 'status_pengerjaan', 'updated_at']),
        );
        $this->assertSame($other, $this->storage->find('jadwal', 1));
    }

    public function test_concurrent_writes_cannot_double_book_a_resident_in_one_week(): void
    {
        $script = <<<'SCRIPT'
            require 'vendor/autoload.php';
            $storage = new App\Services\JsonStorageService($argv[1]);
            try {
                $storage->create('jadwal', [
                    'id_penghuni' => 1,
                    'id_tugas' => (int) $argv[2],
                    'tanggal_piket' => $argv[3],
                    'created_by' => 1,
                ]);
                echo 'created';
            } catch (App\Exceptions\StorageConflictException) {
                echo 'conflict';
            }
            SCRIPT;
        $args = [PHP_BINARY, '-r', $script, $this->dataDirectory];
        $first = new Process([...$args, '1', '2027-02-01'], base_path());
        $second = new Process([...$args, '2', '2027-02-02'], base_path());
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

        $this->assertEqualsCanonicalizing(['created', 'conflict'], [$first->getOutput(), $second->getOutput()]);
        $this->assertSame([1, 2, 3], array_column($this->storage->all('jadwal'), 'id_jadwal'));
    }
}
