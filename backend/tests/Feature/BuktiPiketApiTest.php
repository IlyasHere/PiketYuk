<?php

namespace Tests\Feature;

use App\Services\BuktiPiketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class BuktiPiketApiTest extends CrudApiTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ9sAAAAASUVORK5CYII=';

    private const JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2NjIpLCBxdWFsaXR5ID0gNTAK/9sAQwAQCwwODAoQDg0OEhEQExgoGhgWFhgxIyUdKDozPTw5Mzg3QEhcTkBEV0U3OFBtUVdfYmdoZz5NcXlwZHhcZWdj/9sAQwEREhIYFRgvGhovY0I4QmNjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2Nj/8AAEQgAAQABAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A8/ooooA//9k=';

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.disks.local.root' => $this->dataDirectory.'/private']);
        $this->travelTo(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
    }

    public function test_owner_upload_is_private_and_only_the_manager_can_complete_the_schedule(): void
    {
        $this->asPenghuni();
        $bytes = base64_decode(self::PNG);
        $upload = $this->upload(1, $this->file('nama-klien.jpeg', $bytes))->assertCreated()
            ->assertJsonPath('data.status_pengerjaan', 'menunggu_verifikasi')
            ->assertJsonPath('data.bukti_foto', '/api/jadwal/1/bukti')
            ->assertJsonPath('data.verified_by', null)
            ->assertJsonPath('data.submitted_at', '2026-12-05T03:00:00Z')
            ->json('data');
        $pending = $this->storage->find('jadwal', 1);
        $path = $pending['bukti_foto'];
        $this->assertSame('menunggu_verifikasi', $pending['status_pengerjaan']);
        $this->assertMatchesRegularExpression('#^bukti-piket/1/[a-f0-9]{32}\.png$#', $path);
        Storage::disk('local')->assertExists($path);
        $this->get('/storage/'.$path)->assertNotFound();
        $this->get('/api/jadwal/1/bukti')->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertStreamedContent($bytes);
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_belum_dikerjakan', 0)
            ->assertJsonPath('data.total_menunggu_verifikasi', 1)
            ->assertJsonPath('data.total_selesai', 0)
            ->assertJsonPath('data.jadwal_bersama.0.status_pengerjaan', 'menunggu_verifikasi')
            ->assertJsonMissingPath('data.jadwal_bersama.0.bukti_foto')
            ->assertJsonMissingPath('data.jadwal_bersama.0.versi_bukti');
        $this->upload(1, $this->file('tambahan.jpg', base64_decode(self::JPEG)))->assertConflict();
        $this->assertSame($pending, $this->storage->find('jadwal', 1));
        $approval = ['keputusan' => 'setujui', 'versi_bukti' => $upload['versi_bukti']];
        $this->patchJson('/api/jadwal/1/verifikasi', $approval)->assertForbidden();

        $this->asPengelola();
        $this->get('/api/jadwal/1/bukti')->assertOk()->assertStreamedContent($bytes);
        $this->patchJson('/api/jadwal/1/verifikasi', $approval)->assertOk()
            ->assertJsonPath('data.status_pengerjaan', 'selesai')
            ->assertJsonPath('data.verified_by', 1)
            ->assertJsonPath('data.verified_at', '2026-12-05T03:00:00Z');
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_belum_dikerjakan', 0)
            ->assertJsonPath('data.total_menunggu_verifikasi', 0)
            ->assertJsonPath('data.total_selesai', 1)
            ->assertJsonPath('data.persentase_penyelesaian', 100);
        $this->patchJson('/api/jadwal/1/verifikasi', $approval)->assertConflict();
        $this->asPenghuni();
        $completed = $this->storage->find('jadwal', 1);
        $this->upload(1, $this->file('tambahan.jpg', base64_decode(self::JPEG)))->assertConflict();
        $this->assertSame($completed, $this->storage->find('jadwal', 1));
        $this->assertSame([$path], Storage::disk('local')->allFiles('bukti-piket'));
    }

    public function test_rejection_requires_a_reason_and_a_replacement_has_its_own_verification(): void
    {
        $this->asPenghuni();
        $first = $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertCreated()->json('data');
        $oldPath = $this->storage->find('jadwal', 1)['bukti_foto'];
        $this->asPengelola();
        $decision = ['keputusan' => 'tolak', 'versi_bukti' => $first['versi_bukti']];
        $this->patchJson('/api/jadwal/1/verifikasi', $decision)
            ->assertUnprocessable()->assertJsonValidationErrors('catatan_verifikasi');
        $this->patchJson('/api/jadwal/1/verifikasi', $decision + ['catatan_verifikasi' => str_repeat('a', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors('catatan_verifikasi');
        $this->patchJson('/api/jadwal/1/verifikasi', $decision + ['catatan_verifikasi' => 'Foto perlu lebih jelas.'])
            ->assertOk()->assertJsonPath('data.status_pengerjaan', 'ditolak');
        $before = file_get_contents($this->dataDirectory.'/jadwal.json');
        $this->getJson('/api/jadwal/1')->assertOk()
            ->assertJsonPath('data.status_pengerjaan', 'ditolak')
            ->assertJsonPath('data.bukti_foto', '/api/jadwal/1/bukti')
            ->assertJsonPath('data.catatan_verifikasi', 'Foto perlu lebih jelas.');
        $this->get('/api/jadwal/1/bukti')->assertOk()->assertStreamedContent(base64_decode(self::PNG));
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.total_ditolak', 1);
        $this->assertSame($before, file_get_contents($this->dataDirectory.'/jadwal.json'));
        $this->putJson('/api/jadwal/1', ['id_penghuni' => 2, 'id_tugas' => 1, 'tanggal_piket' => '2026-12-05'])
            ->assertConflict();
        $this->putJson('/api/jadwal/1', ['id_penghuni' => 1, 'id_tugas' => 1, 'tanggal_piket' => '2026-12-07'])
            ->assertConflict();
        $this->putJson('/api/jadwal/1', ['id_penghuni' => 1, 'id_tugas' => 1, 'tanggal_piket' => '2026-11-30'])
            ->assertOk()->assertJsonPath('data.tanggal_piket', '2026-12-05');

        $this->asPenghuni();
        $this->travelTo(Carbon::parse('2026-12-07 00:00:00', 'Asia/Jakarta'));
        $this->getJson('/api/jadwal/1')->assertOk()->assertJsonPath('data.catatan_verifikasi', 'Foto perlu lebih jelas.');
        $this->upload(1, $this->file('tidak-valid.png', 'berkas teks'))->assertUnprocessable();
        Storage::disk('local')->assertExists($oldPath);
        $this->assertSame('ditolak', $this->storage->find('jadwal', 1)['status_pengerjaan']);
        $replacement = $this->upload(1, $this->file('baru.jpg', base64_decode(self::JPEG)))->assertCreated()
            ->assertJsonPath('data.status_pengerjaan', 'menunggu_verifikasi')
            ->assertJsonPath('data.catatan_verifikasi', null)
            ->assertJsonPath('data.verified_by', null)
            ->json('data');
        $newPath = $this->storage->find('jadwal', 1)['bukti_foto'];
        $this->assertNotSame($oldPath, $newPath);
        $this->assertNull($this->storage->find('jadwal', 1)['verified_at']);
        $this->assertStringEndsWith('.jpg', $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        $this->get('/api/jadwal/1/bukti')->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertStreamedContent(base64_decode(self::JPEG));

        $this->asPengelola();
        $this->patchJson('/api/jadwal/1/verifikasi', [
            'keputusan' => 'setujui', 'versi_bukti' => $first['versi_bukti'],
        ])->assertConflict();
        $approval = ['keputusan' => 'setujui', 'versi_bukti' => $replacement['versi_bukti']];
        Storage::disk('local')->delete($newPath);
        $this->patchJson('/api/jadwal/1/verifikasi', $approval)->assertConflict();
        Storage::disk('local')->put($newPath, base64_decode(self::JPEG));
        $this->patchJson('/api/jadwal/1/verifikasi', $approval)->assertOk()->assertJsonPath('data.status_pengerjaan', 'selesai');
        $this->deleteJson('/api/jadwal/1')->assertOk();
        Storage::disk('local')->assertMissing($newPath);
        $this->get('/api/jadwal/1/bukti')->assertNotFound();
    }

    public static function periodBoundaries(): array
    {
        return [
            'Senin 00.00 WIB' => ['2026-11-29 17:00:00'],
            'Minggu 23.59 WIB' => ['2026-12-06 16:59:59'],
        ];
    }

    #[DataProvider('periodBoundaries')]
    public function test_upload_requires_an_active_period_in_jakarta(string $withinPeriod): void
    {
        $this->asPenghuni();
        $bytes = base64_decode(self::PNG);

        $this->travelTo(Carbon::parse('2026-11-29 16:59:59', 'UTC'));
        $this->upload(1, $this->file('bukti.png', $bytes))->assertConflict();
        $this->travelTo(Carbon::parse('2026-12-06 17:00:00', 'UTC'));
        $this->upload(1, $this->file('bukti.png', $bytes))->assertConflict();
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-piket'));

        $this->travelTo(Carbon::parse($withinPeriod, 'UTC'));
        $this->upload(1, $this->file('bukti.png', $bytes))->assertCreated()
            ->assertJsonPath('data.status_pengerjaan', 'menunggu_verifikasi')
            ->assertJsonPath('data.tanggal_piket', '2026-12-05');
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

    public function test_guests_other_residents_and_managers_cannot_upload_for_the_owner(): void
    {
        $this->getJson('/api/jadwal/1/bukti')->assertUnauthorized();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertUnauthorized();

        $this->asPenghuni();
        $this->upload(2, $this->file('bukti.png', base64_decode(self::PNG)))->assertNotFound();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertCreated();
        $this->withSession(['piket_user_id' => $this->addResidentAccount(2)]);
        $this->getJson('/api/jadwal/1/bukti')->assertNotFound();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertNotFound();

        $this->asPengelola();
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertForbidden();
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-piket'));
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
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertConflict();
    }

    public function test_legacy_submitted_and_completed_photos_remain_accessible_without_rewriting_json(): void
    {
        $firstPath = $this->putLegacyEvidence(1, 'menunggu_verifikasi');
        $secondPath = $this->putLegacyEvidence(2, 'selesai');
        $before = file_get_contents($this->dataDirectory.'/jadwal.json');

        $this->asPenghuni();
        $this->getJson('/api/jadwal/1')->assertOk()->assertJsonPath('data.status_pengerjaan', 'menunggu_verifikasi');
        $this->get('/api/jadwal/1/bukti')->assertOk()->assertStreamedContent(base64_decode(self::PNG));
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.total_menunggu_verifikasi', 1);
        $this->upload(1, $this->file('bukti.png', base64_decode(self::PNG)))->assertConflict();
        $this->getJson('/api/jadwal/2/bukti')->assertNotFound();

        $this->asPengelola();
        $this->getJson('/api/jadwal/2')->assertOk()->assertJsonPath('data.status_pengerjaan', 'selesai');
        $this->get('/api/jadwal/2/bukti')->assertOk()->assertStreamedContent(base64_decode(self::PNG));
        Storage::disk('local')->assertExists([$firstPath, $secondPath]);
        $this->assertSame($before, file_get_contents($this->dataDirectory.'/jadwal.json'));
    }

    private function putLegacyEvidence(int $id, string $status): string
    {
        $path = 'bukti-piket/'.$id.'/'.str_repeat('a', 32).'.png';
        Storage::disk('local')->put($path, base64_decode(self::PNG));
        $file = $this->dataDirectory.'/jadwal.json';
        $document = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        foreach ($document['records'] as &$record) {
            if ($record['id_jadwal'] === $id) {
                $record['status_pengerjaan'] = $status;
                $record['bukti_foto'] = $path;
                $record['submitted_at'] = '2026-12-05T03:00:00Z';
                break;
            }
        }
        file_put_contents($file, json_encode($document, JSON_THROW_ON_ERROR));

        return $path;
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
