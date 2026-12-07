<?php

namespace Tests\Feature;

use App\Services\JsonStorageService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class PostgresReadSnapshotTest extends TestCase
{
    private function rows(array $entities): array
    {
        return array_map(fn ($entity) => (object) [
            'entity' => $entity,
            'document' => file_get_contents(storage_path("app/seeds/{$entity}.json")),
        ], $entities);
    }

    public function test_read_snapshot_reuses_one_query_and_is_released_after_request(): void
    {
        config(['piketyuk.storage_driver' => 'pgsql']);
        $storage = new JsonStorageService;
        $entities = ['users', 'penghuni', 'tugas', 'jadwal'];
        DB::shouldReceive('select')->once()->withArgs(fn ($sql, $bindings) => $bindings === $entities)
            ->andReturn($this->rows($entities));
        DB::shouldReceive('select')->once()->withArgs(fn ($sql, $bindings) => $bindings === ['users'])
            ->andReturn($this->rows(['users']));

        $storage->withReadSnapshot($entities, function () use ($storage): void {
            $this->assertCount(2, $storage->snapshot('users', 'penghuni'));
            $this->assertSame(['jadwal', 'tugas'], array_keys($storage->snapshot('jadwal', 'tugas')));
            $this->assertNotEmpty($storage->all('users'));
        });
        $this->assertNotEmpty($storage->all('users'));
    }

    public function test_read_snapshot_is_released_even_after_exception(): void
    {
        config(['piketyuk.storage_driver' => 'pgsql']);
        $storage = new JsonStorageService;
        DB::shouldReceive('select')->twice()->withArgs(fn ($sql, $bindings) => $bindings === ['users'])
            ->andReturn($this->rows(['users']));

        try {
            $storage->withReadSnapshot(['users'], fn () => throw new RuntimeException('uji'));
            $this->fail('Exception harus diteruskan.');
        } catch (RuntimeException $exception) {
            $this->assertSame('uji', $exception->getMessage());
        }
        $this->assertNotEmpty($storage->all('users'));
    }
}
