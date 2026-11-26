<?php

namespace Tests\Feature;

class TugasApiTest extends CrudApiTestCase
{
    private const VALID = [
        'nama_tugas' => 'Lap rak',
        'deskripsi_tugas' => 'Lap rak bersama.',
        'lokasi_tugas' => 'Dapur',
    ];

    public function test_pengelola_can_create_read_update_and_delete_a_task(): void
    {
        $this->asPengelola();

        $this->getJson('/api/tugas')->assertOk()->assertJsonCount(2, 'data');
        $created = $this->postJson('/api/tugas', self::VALID)->assertCreated()->json('data');
        $url = '/api/tugas/'.$created['id_tugas'];
        $this->getJson($url)->assertOk()->assertJsonPath('data.nama_tugas', self::VALID['nama_tugas']);
        $this->putJson($url, ['lokasi_tugas' => 'Lorong'] + self::VALID)
            ->assertOk()->assertJsonPath('data.lokasi_tugas', 'Lorong')->assertJsonPath('data.created_at', $created['created_at']);
        $this->deleteJson($url)->assertOk()->assertJsonPath('data', null);
        $this->getJson($url)->assertNotFound();
        $this->assertCount(2, $this->storage->all('tugas'));
    }

    public function test_invalid_fields_missing_ids_and_linked_tasks_are_rejected(): void
    {
        $this->asPengelola();
        $invalid = ['nama_tugas' => str_repeat('a', 101), 'deskripsi_tugas' => '', 'lokasi_tugas' => 5];
        $this->postJson('/api/tugas', $invalid)->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_tugas', 'deskripsi_tugas', 'lokasi_tugas']);
        $this->putJson('/api/tugas/1', $invalid)->assertUnprocessable();
        $this->getJson('/api/tugas/999')->assertNotFound();
        $this->putJson('/api/tugas/999', self::VALID)->assertNotFound();
        $this->deleteJson('/api/tugas/999')->assertNotFound();
        $this->deleteJson('/api/tugas/1')->assertConflict();
        $this->assertNotNull($this->storage->find('tugas', 1));
        $this->assertSame(1, $this->storage->find('jadwal', 1)['id_tugas']);
    }

    public function test_residents_can_read_tasks_and_only_pengelola_can_write(): void
    {
        $writes = [['POST', '/api/tugas'], ['PUT', '/api/tugas/1'], ['DELETE', '/api/tugas/1']];
        foreach ([['GET', '/api/tugas'], ['GET', '/api/tugas/1'], ...$writes] as [$method, $path]) {
            $this->json($method, $path, self::VALID)->assertUnauthorized();
        }
        $this->asPenghuni();
        $this->getJson('/api/tugas')->assertOk();
        $this->getJson('/api/tugas/1')->assertOk();
        foreach ($writes as [$method, $path]) {
            $this->json($method, $path, self::VALID)->assertForbidden();
        }
    }
}
