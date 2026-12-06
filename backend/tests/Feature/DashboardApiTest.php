<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;

class DashboardApiTest extends CrudApiTestCase
{
    public function test_pengelola_sees_weekly_statistics_and_unassigned_residents_in_jakarta_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 17:30:00', 'UTC'));
        $this->asPengelola();
        $third = $this->addResident('Sinta Contoh', '03');
        $fourth = $this->addResident('Budi Contoh', '04');
        $sunday = $this->addSchedule($third, 1, '2026-12-13');
        $monday = $this->addSchedule(1, 1, '2026-12-07', 'selesai');
        $mondaySecond = $this->addSchedule(2, 2, '2026-12-07', 'sedang_dikerjakan');
        $this->addSchedule($fourth, 2, '2026-12-14');
        $before = file_get_contents($this->dataDirectory.'/jadwal.json');

        $response = $this->getJson('/api/dashboard')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.periode', [
                'mulai' => '2026-12-07',
                'akhir' => '2026-12-13',
                'hari_ini' => '2026-12-07',
                'zona_waktu' => 'Asia/Jakarta',
            ])
            ->assertJsonPath('data.total_penghuni', 4)
            ->assertJsonPath('data.total_tugas', 2)
            ->assertJsonPath('data.total_jadwal', 3)
            ->assertJsonPath('data.total_belum_dikerjakan', 2)
            ->assertJsonMissingPath('data.total_sedang_dikerjakan')
            ->assertJsonPath('data.total_menunggu_verifikasi', 0)
            ->assertJsonPath('data.total_ditolak', 0)
            ->assertJsonPath('data.total_selesai', 1)
            ->assertJsonPath('data.persentase_penyelesaian', 33.33)
            ->assertJsonPath('data.jadwal_hari_ini.0.tugas.lokasi_tugas', 'Dapur bersama')
            ->assertJsonCount(1, 'data.penghuni_belum_terjadwal')
            ->assertJsonPath('data.penghuni_belum_terjadwal.0.id_penghuni', $fourth)
            ->assertJsonPath('data.penghuni_belum_terjadwal.0.nama_penghuni', 'Budi Contoh')
            ->assertJsonPath('data.penghuni_belum_terjadwal.0.nomor_kamar', '04')
            ->assertJsonMissingPath('data.penghuni_belum_terjadwal.0.nomor_telepon')
            ->assertJsonMissingPath('data.jadwal_hari_ini.0.pengelola.email')
            ->assertJsonMissingPath('data.jadwal_hari_ini.0.pengelola.password')
            ->assertJsonMissingPath('data.jadwal_hari_ini.0.penghuni.nomor_telepon');

        $this->assertSame([$monday, $mondaySecond, $sunday], array_column($response->json('data.jadwal_minggu_ini'), 'id_jadwal'));
        $this->assertSame([$mondaySecond, $sunday], array_column($response->json('data.jadwal_hari_ini'), 'id_jadwal'));
        $this->assertSame($before, file_get_contents($this->dataDirectory.'/jadwal.json'));
    }

    public function test_penghuni_sees_personal_history_and_anonymous_shared_schedules(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 05:00:00', 'UTC'));
        $this->asPenghuni();
        $personal = $this->addSchedule(1, 2, '2026-12-09', 'sedang_dikerjakan');
        $shared = $this->addSchedule(2, 1, '2026-12-13', 'selesai');
        $this->addSchedule(1, 2, '2026-12-14');
        $this->addSchedule(2, 2, '2026-12-02', 'selesai');

        $response = $this->getJson('/api/dashboard?id_penghuni=2')->assertOk()
            ->assertJsonPath('data.total_jadwal', 1)
            ->assertJsonPath('data.total_belum_dikerjakan', 1)
            ->assertJsonMissingPath('data.total_sedang_dikerjakan')
            ->assertJsonPath('data.total_selesai', 0)
            ->assertJsonCount(1, 'data.jadwal_pribadi_minggu_ini')
            ->assertJsonPath('data.jadwal_pribadi_minggu_ini.0.id_jadwal', $personal)
            ->assertJsonPath('data.jadwal_pribadi_minggu_ini.0.tugas.nama_tugas', 'Bersihkan dapur')
            ->assertJsonPath('data.jadwal_pribadi_minggu_ini.0.tugas.lokasi_tugas', 'Dapur bersama')
            ->assertJsonMissingPath('data.total_penghuni')
            ->assertJsonMissingPath('data.penghuni_belum_terjadwal')
            ->assertJsonPath('data.jadwal_bersama', [
                [
                    'tanggal_piket' => '2026-12-09',
                    'status_pengerjaan' => 'belum_dikerjakan',
                    'tugas' => ['id_tugas' => 2, 'nama_tugas' => 'Bersihkan dapur', 'lokasi_tugas' => 'Dapur bersama'],
                ],
                [
                    'tanggal_piket' => '2026-12-13',
                    'status_pengerjaan' => 'selesai',
                    'tugas' => ['id_tugas' => 1, 'nama_tugas' => 'Sapu lorong', 'lokasi_tugas' => 'Lorong lantai satu'],
                ],
            ]);

        $this->assertSame([1], array_column($response->json('data.riwayat_piket'), 'id_jadwal'));
        $this->getJson('/api/jadwal/'.$shared)->assertNotFound();

        $this->travelTo(Carbon::parse('2026-12-13 17:00:00', 'UTC'));
        $history = $this->getJson('/api/dashboard')->assertOk()->json('data.riwayat_piket');
        $this->assertSame([$personal, 1], array_column($history, 'id_jadwal'));
    }

    public function test_empty_dashboard_lists_and_counts_are_returned_for_both_roles(): void
    {
        $this->storage->delete('jadwal', 1);
        $this->storage->delete('jadwal', 2);
        $this->asPenghuni();
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_jadwal', 0)
            ->assertJsonPath('data.jadwal_pribadi_minggu_ini', [])
            ->assertJsonPath('data.jadwal_bersama', [])
            ->assertJsonPath('data.riwayat_piket', []);

        $this->storage->delete('users', 2);
        $this->storage->delete('penghuni', 1);
        $this->storage->delete('penghuni', 2);
        $this->storage->delete('tugas', 1);
        $this->storage->delete('tugas', 2);
        $this->asPengelola();
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.total_penghuni', 0)
            ->assertJsonPath('data.total_tugas', 0)
            ->assertJsonPath('data.total_jadwal', 0)
            ->assertJsonPath('data.total_belum_dikerjakan', 0)
            ->assertJsonMissingPath('data.total_sedang_dikerjakan')
            ->assertJsonPath('data.total_menunggu_verifikasi', 0)
            ->assertJsonPath('data.total_ditolak', 0)
            ->assertJsonPath('data.total_selesai', 0)
            ->assertJsonPath('data.persentase_penyelesaian', 0)
            ->assertJsonPath('data.jadwal_hari_ini', [])
            ->assertJsonPath('data.jadwal_minggu_ini', [])
            ->assertJsonPath('data.penghuni_belum_terjadwal', []);
    }

    public function test_dashboard_requires_an_authenticated_session(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    private function addResident(string $name, string $room): int
    {
        return $this->storage->create('penghuni', [
            'nama_penghuni' => $name,
            'nomor_kamar' => $room,
            'nomor_telepon' => '080000000003',
        ])['id_penghuni'];
    }

    private function addSchedule(int $resident, int $task, string $date, string $status = 'belum_dikerjakan'): int
    {
        $created = $this->storage->create('jadwal', [
            'id_penghuni' => $resident,
            'id_tugas' => $task,
            'tanggal_piket' => $date,
            'created_by' => 1,
        ]);
        if ($status === 'selesai') {
            $this->storage->update('jadwal', $created['id_jadwal'], [
                'status_pengerjaan' => 'menunggu_verifikasi',
                'bukti_foto' => 'bukti-piket/'.$created['id_jadwal'].'/'.str_repeat('a', 32).'.png',
                'submitted_at' => '2026-12-07T00:00:00Z',
            ]);
            $this->storage->update('jadwal', $created['id_jadwal'], [
                'status_pengerjaan' => 'selesai',
                'verified_by' => 1,
                'verified_at' => '2026-12-07T01:00:00Z',
            ]);
        } else {
            $this->storage->update('jadwal', $created['id_jadwal'], ['status_pengerjaan' => $status]);
        }

        return $created['id_jadwal'];
    }
}
