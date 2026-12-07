<?php

namespace Tests\Feature;

class PenghuniApiTest extends CrudApiTestCase
{
    private const VALID = [
        'nama_penghuni' => 'Sinta Uji',
        'nomor_kamar' => '03',
        'nomor_telepon' => '+628100000003',
    ];

    public function test_pengelola_can_create_read_update_and_delete_a_resident(): void
    {
        $this->asPengelola();

        $this->getJson('/api/penghuni')->assertOk()->assertJsonCount(2, 'data');
        $created = $this->postJson('/api/penghuni', self::VALID)
            ->assertCreated()->assertJsonPath('data.nomor_kamar', '03')->json('data');
        $url = '/api/penghuni/'.$created['id_penghuni'];
        $this->getJson($url)->assertOk()->assertJsonPath('data.nama_penghuni', 'Sinta Uji');
        $this->putJson($url, ['nomor_kamar' => '04'] + self::VALID)
            ->assertOk()->assertJsonPath('data.nomor_kamar', '04')->assertJsonPath('data.created_at', $created['created_at']);
        $this->deleteJson($url)->assertOk()->assertJsonPath('data', null);
        $this->getJson($url)->assertNotFound();
        $this->assertCount(2, $this->storage->all('penghuni'));
    }

    public function test_name_change_is_persisted_in_the_linked_account(): void
    {
        $this->asPengelola();
        $previous = $this->storage->find('users', 2);
        $data = self::VALID;
        $data['nama_penghuni'] = 'Rani Nama Baru';
        $this->putJson('/api/penghuni/1', $data)->assertOk()->assertJsonPath('data.nama_penghuni', $data['nama_penghuni']);

        $user = $this->storage->find('users', 2);
        $this->assertSame($data['nama_penghuni'], $user['nama']);
        $this->assertSame($previous['email'], $user['email']);
        $this->assertSame($previous['password'], $user['password']);
        $this->asPenghuni();
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.nama', $data['nama_penghuni']);
    }

    public function test_invalid_fields_and_missing_residents_are_rejected(): void
    {
        $this->asPengelola();
        $invalid = ['nama_penghuni' => '', 'nomor_kamar' => 3, 'nomor_telepon' => '12ab'];
        $this->postJson('/api/penghuni', $invalid)->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_penghuni', 'nomor_kamar', 'nomor_telepon']);
        $this->putJson('/api/penghuni/1', $invalid)->assertUnprocessable()
            ->assertJsonValidationErrors('nomor_telepon');
        $this->getJson('/api/penghuni/999')->assertNotFound();
        $this->putJson('/api/penghuni/999', self::VALID)->assertNotFound();
        $this->deleteJson('/api/penghuni/999')->assertNotFound();
        $this->assertSame('Rani Contoh', $this->storage->find('penghuni', 1)['nama_penghuni']);
    }

    public function test_related_account_or_schedule_blocks_deletion(): void
    {
        $this->asPengelola();
        $this->deleteJson('/api/jadwal/1')->assertOk();
        $this->deleteJson('/api/penghuni/1')->assertConflict()->assertJsonPath('message', 'Penghuni masih terhubung dengan akun.');
        $this->deleteJson('/api/penghuni/2')->assertConflict();
        $this->assertCount(2, $this->storage->all('penghuni'));
        $this->assertSame(2, $this->storage->find('jadwal', 2)['id_penghuni']);
    }

    public function test_guests_and_residents_cannot_access_resident_endpoints(): void
    {
        $routes = [['GET', '/api/penghuni'], ['GET', '/api/penghuni/1'], ['POST', '/api/penghuni'],
            ['PUT', '/api/penghuni/1'], ['DELETE', '/api/penghuni/1']];
        foreach ($routes as [$method, $path]) {
            $this->json($method, $path, self::VALID)->assertUnauthorized();
        }

        $this->asPenghuni();
        foreach ($routes as [$method, $path]) {
            $this->json($method, $path, self::VALID)->assertForbidden();
        }
    }
}
