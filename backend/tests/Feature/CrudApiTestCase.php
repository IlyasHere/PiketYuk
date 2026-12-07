<?php

namespace Tests\Feature;

use App\Services\JsonStorageService;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

abstract class CrudApiTestCase extends TestCase
{
    protected string $dataDirectory;
    protected JsonStorageService $storage;

    protected function setUp(): void
    {
        parent::setUp();

        config(['hashing.bcrypt.rounds' => 4]);
        $this->dataDirectory = sys_get_temp_dir().'/piketyuk-crud-'.bin2hex(random_bytes(8));
        $this->storage = new JsonStorageService($this->dataDirectory);
        $this->storage->initializeFromSeeds(storage_path('app/seeds'), fn () => Hash::make(bin2hex(random_bytes(12))));
        $this->app->instance(JsonStorageService::class, $this->storage);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->dataDirectory);

        parent::tearDown();
    }

    protected function asPengelola(): void
    {
        $this->withSession(['piket_user_id' => 1]);
    }

    protected function asPenghuni(): void
    {
        $this->withSession(['piket_user_id' => 2]);
    }
}
