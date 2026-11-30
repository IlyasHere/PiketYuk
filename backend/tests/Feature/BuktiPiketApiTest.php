<?php

namespace Tests\Feature;

use App\Services\BuktiPiketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use RuntimeException;

class BuktiPiketApiTest extends CrudApiTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ9sAAAAASUVORK5CYII=';

    private const JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2NjIpLCBxdWFsaXR5ID0gNTAK/9sAQwAQCwwODAoQDg0OEhEQExgoGhgWFhgxIyUdKDozPTw5Mzg3QEhcTkBEV0U3OFBtUVdfYmdoZz5NcXlwZHhcZWdj/9sAQwEREhIYFRgvGhovY0I4QmNjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2Nj/8AAEQgAAQABAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A8/ooooA//9k=';

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.disks.local.root' => $this->dataDirectory.'/private']);
    }

    public function test_owner_uploads_private_evidence_and_only_manager_can_approve(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
        $this->asPenghuni();
        $bytes = base64_decode(self::PNG);
        $pending = $this->upload(1, $this->file('nama-klien.jpeg', $bytes))->assertCreated()
            ->assertJsonPath('data.status_pengerjaan', 'menunggu_verifikasi')
            ->assertJsonPath('data.bukti_foto', '/api/jadwal/1/bukti')
            ->assertJsonPath('data.verified_by', null)
            ->assertJsonPath('data.submitted_at', '2026-12-05T03:00:00Z')->json('data');
        $path = $this->storage->find('jadwal', 1)['bukti_foto'];
        $this->assertMatchesRegularExpression('#^bukti-piket/1/[a-f0-9]{32}\.png$#', $path);
        Storage::disk('local')->assertExists($path);
        $this->get('/storage/'.$path)->assertNotFound();
        $this->get('/api/jadwal/1/bukti')->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertStreamedContent($bytes);
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_menunggu_verifikasi', 1)
            ->assertJsonPath('data.total_selesai', 0)
            ->assertJsonMissingPath('data.jadwal_bersama.0.bukti_foto')
            ->assertJsonMissingPath('data.jadwal_bersama.0.versi_bukti');
        $this->upload(1, $this->file('tambahan.png', $bytes))->assertConflict();
        $this->patchJson('/api/jadwal/1/status', ['status_pengerjaan' => 'sedang_dikerjakan'])->assertConflict();
        $this->patchJson('/api/jadwal/1/verifikasi', ['keputusan' => 'setujui', 'versi_bukti' => $pending['versi_bukti']])
            ->assertForbidden();

        $this->asPengelola();
        $this->get('/api/jadwal/1/bukti')->assertOk()->assertStreamedContent($bytes);
        $this->patchJson('/api/jadwal/1/verifikasi', ['keputusan' => 'setujui', 'versi_bukti' => $pending['versi_bukti']])
            ->assertOk()->assertJsonPath('data.status_pengerjaan', 'selesai')
            ->assertJsonPath('data.verified_by', 1)
            ->assertJsonPath('data.verified_at', '2026-12-05T03:00:00Z');
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_menunggu_verifikasi', 0)
            ->assertJsonPath('data.total_selesai', 1)
            ->assertJsonPath('data.persentase_penyelesaian', 100);
        $this->patchJson('/api/jadwal/1/verifikasi', ['keputusan' => 'setujui', 'versi_bukti' => $pending['versi_bukti']])
            ->assertConflict();
        $this->asPenghuni();
        $this->upload(1, $this->file('tambahan.png', $bytes))->assertConflict();
        $this->assertSame([$path], Storage::disk('local')->allFiles('bukti-piket'));
    }

    public function test_rejected_evidence_can_be_replaced_and_deleted_with_the_schedule(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
        $this->asPenghuni();
        $first = $this->upload(1, $this->file('lama.png', base64_decode(self::PNG)))->assertCreated()->json('data');
        $oldPath = $this->storage->find('jadwal', 1)['bukti_foto'];
        $this->asPengelola();
        $payload = ['keputusan' => 'tolak', 'versi_bukti' => $first['versi_bukti']];
        $this->patchJson('/api/jadwal/1/verifikasi', $payload)->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_verifikasi');
        $this->patchJson('/api/jadwal/1/verifikasi', $payload + ['catatan_verifikasi' => 'Foto perlu lebih jelas.'])
            ->assertOk()->assertJsonPath('data.status_pengerjaan', 'ditolak')
            ->assertJsonPath('data.catatan_verifikasi', 'Foto perlu lebih jelas.');
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.total_ditolak', 1);
        $this->putJson('/api/jadwal/1', ['id_penghuni' => 2, 'id_tugas' => 1, 'tanggal_piket' => '2026-12-05'])
            ->assertConflict();

        $this->asPenghuni();
        $this->upload(1, $this->file('tidak-valid.png', 'berkas teks'))->assertUnprocessable();
        Storage::disk('local')->assertExists($oldPath);
        $this->assertSame('ditolak', $this->storage->find('jadwal', 1)['status_pengerjaan']);
        $new = $this->upload(1, $this->file('baru.jpg', base64_decode(self::JPEG)))->assertCreated()
            ->assertJsonPath('data.status_pengerjaan', 'menunggu_verifikasi')
            ->assertJsonPath('data.verified_at', null)
            ->assertJsonPath('data.verified_by', null)
            ->assertJsonPath('data.catatan_verifikasi', null)->json('data');
        $newPath = $this->storage->find('jadwal', 1)['bukti_foto'];
        $this->assertNotSame($first['versi_bukti'], $new['versi_bukti']);
        $this->assertStringEndsWith('.jpg', $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        $this->get('/api/jadwal/1/bukti')->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertStreamedContent(base64_decode(self::JPEG));

        $this->asPengelola();
        $this->patchJson('/api/jadwal/1/verifikasi', ['keputusan' => 'setujui', 'versi_bukti' => $first['versi_bukti']])
            ->assertConflict();
        $this->deleteJson('/api/jadwal/1')->assertOk();
        Storage::disk('local')->assertMissing($newPath);
        $this->get('/api/jadwal/1/bukti')->assertNotFound();
    }

    public function test_file_validation_uses_content_and_limits_each_upload_to_two_megabytes(): void
    {
        $this->asPenghuni();
        $this->upload(1, $this->file('palsu.png', '<?php echo "uji";'))->assertUnprocessable()
            ->assertJsonValidationErrors('bukti_foto');
        $bytes = base64_decode(self::PNG);
        $large = $this->file('besar.png', str_pad($bytes, 2 * 1024 * 1024 + 1, 'a'));
        $this->upload(1, $large)->assertUnprocessable()
            ->assertJsonPath('errors.bukti_foto.0', 'Ukuran foto maksimal 2 MB.');
        $this->post('/api/jadwal/1/bukti', [], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('bukti_foto');
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-piket'));
        $this->assertSame('belum_dikerjakan', $this->storage->find('jadwal', 1)['status_pengerjaan']);

        $limit = $this->file('pas.png', str_pad($bytes, 2 * 1024 * 1024, 'a'));
        $this->upload(1, $limit)->assertCreated();
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-piket'));
    }

    public function test_guests_and_other_residents_cannot_access_evidence_or_bypass_approval(): void
    {
        $this->getJson('/api/jadwal/1/bukti')->assertUnauthorized();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertUnauthorized();

        $this->asPenghuni();
        $this->upload(2, $this->file('bukti.png', base64_decode(self::PNG)))->assertNotFound();
        $this->patchJson('/api/jadwal/1/status', ['status_pengerjaan' => 'selesai'])->assertUnprocessable();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertCreated();
        $this->withSession(['piket_user_id' => $this->addResidentAccount(2)]);
        $this->getJson('/api/jadwal/1/bukti')->assertNotFound();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertNotFound();

        $this->asPengelola();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertForbidden();
        $this->patchJson('/api/jadwal/1/status', ['status_pengerjaan' => 'selesai'])->assertUnprocessable();
        $this->patchJson('/api/jadwal/2/verifikasi', ['keputusan' => 'setujui', 'versi_bukti' => str_repeat('a', 64)])
            ->assertConflict();
    }

    public function test_failed_upload_cleans_new_file_without_changing_the_schedule(): void
    {
        $this->app->instance(BuktiPiketService::class, new class extends BuktiPiketService
        {
            public function store(string $path, UploadedFile $photo): void
            {
                parent::store($path, $photo);
                throw new RuntimeException('Simulasi kegagalan penyimpanan.');
            }
        });
        $this->asPenghuni();
        $before = $this->storage->find('jadwal', 1);
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertServerError();
        $this->assertSame($before, $this->storage->find('jadwal', 1));
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-piket'));
    }

    public function test_legacy_completed_records_preserve_status_without_evidence_metadata(): void
    {
        $path = $this->dataDirectory.'/jadwal.json';
        $document = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $document['records'][0]['status_pengerjaan'] = 'selesai';
        foreach (['bukti_foto', 'submitted_at', 'verified_at', 'verified_by', 'catatan_verifikasi'] as $field) {
            unset($document['records'][0][$field]);
        }
        file_put_contents($path, json_encode($document, JSON_THROW_ON_ERROR));

        $this->asPenghuni();
        $this->getJson('/api/jadwal/1')->assertOk()
            ->assertJsonPath('data.status_pengerjaan', 'selesai')
            ->assertJsonPath('data.bukti_foto', null)
            ->assertJsonPath('data.verified_by', null);
        $this->getJson('/api/jadwal/1/bukti')->assertNotFound();
        $this->patchJson('/api/jadwal/1/status', ['status_pengerjaan' => 'sedang_dikerjakan'])->assertConflict();
    }

    private function upload(int $id, UploadedFile $file): TestResponse
    {
        return $this->post("/api/jadwal/{$id}/bukti", ['bukti_foto' => $file], ['Accept' => 'application/json']);
    }

    private function file(string $name, string $bytes): UploadedFile
    {
        $path = tempnam($this->dataDirectory, 'foto-uji-');
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, null, UPLOAD_ERR_OK, true);
    }

    private function addResidentAccount(int $idPenghuni): int
    {
        return $this->storage->create('users', [
            'id_penghuni' => $idPenghuni,
            'nama' => 'Dimas Contoh',
            'email' => 'dimas@example.test',
            'password' => Hash::make(bin2hex(random_bytes(12))),
            'role' => 'penghuni',
        ])['id_user'];
    }
}
