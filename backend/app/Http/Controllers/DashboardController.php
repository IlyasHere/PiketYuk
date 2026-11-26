<?php

namespace App\Http\Controllers;

use App\Http\Resources\JadwalPresenter;
use App\Services\JsonStorageService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class DashboardController extends ApiController
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(private readonly JsonStorageService $storage) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('piket_user');
        $today = CarbonImmutable::now(self::TIMEZONE);
        $monday = $today->startOfWeek(CarbonInterface::MONDAY);
        $period = [
            'mulai' => $monday->toDateString(),
            'akhir' => $monday->addDays(6)->toDateString(),
            'hari_ini' => $today->toDateString(),
            'zona_waktu' => self::TIMEZONE,
        ];

        $snapshot = $this->storage->snapshot('jadwal', 'penghuni', 'tugas', 'users');
        $presenter = new JadwalPresenter($snapshot);
        $schedules = $snapshot['jadwal'];
        usort($schedules, static fn (array $first, array $second): int =>
            [$first['tanggal_piket'], $first['id_jadwal']] <=> [$second['tanggal_piket'], $second['id_jadwal']]);
        $thisWeek = array_values(array_filter($schedules, static fn (array $jadwal): bool =>
            $jadwal['tanggal_piket'] >= $period['mulai'] && $jadwal['tanggal_piket'] <= $period['akhir']));

        $data = $user['role'] === 'pengelola'
            ? $this->pengelola($snapshot, $thisWeek, $period['hari_ini'], $presenter)
            : $this->penghuni($schedules, $thisWeek, $period['hari_ini'], $user['id_penghuni'], $presenter);

        return $this->respond('Ringkasan dashboard.', ['periode' => $period] + $data);
    }

    private function pengelola(array $snapshot, array $thisWeek, string $today, JadwalPresenter $presenter): array
    {
        $stats = $this->statistics($thisWeek);
        $scheduleToday = array_values(array_filter($thisWeek, static fn (array $jadwal): bool => $jadwal['tanggal_piket'] === $today));
        $assigned = array_column($thisWeek, 'id_penghuni', 'id_penghuni');
        $unassigned = [];

        foreach ($snapshot['penghuni'] as $resident) {
            if (! isset($assigned[$resident['id_penghuni']])) {
                $unassigned[] = Arr::only($resident, ['id_penghuni', 'nama_penghuni', 'nomor_kamar']);
            }
        }

        return $stats + [
            'total_penghuni' => count($snapshot['penghuni']),
            'total_tugas' => count($snapshot['tugas']),
            'persentase_penyelesaian' => $stats['total_jadwal'] === 0 ? 0 : round(100 * $stats['total_selesai'] / $stats['total_jadwal'], 2),
            'jadwal_hari_ini' => array_map($presenter->detail(...), $scheduleToday),
            'jadwal_minggu_ini' => array_map($presenter->detail(...), $thisWeek),
            'penghuni_belum_terjadwal' => $unassigned,
        ];
    }

    private function penghuni(array $schedules, array $thisWeek, string $today, int $idPenghuni, JadwalPresenter $presenter): array
    {
        $isOwned = static fn (array $jadwal): bool => $jadwal['id_penghuni'] === $idPenghuni;
        $personal = array_values(array_filter($thisWeek, $isOwned));
        $history = array_values(array_filter($schedules, static fn (array $jadwal): bool =>
            $isOwned($jadwal) && $jadwal['tanggal_piket'] < $today));

        return $this->statistics($personal) + [
            'jadwal_pribadi_minggu_ini' => array_map($presenter->detail(...), $personal),
            'jadwal_bersama' => array_map($presenter->bersama(...), $thisWeek),
            'riwayat_piket' => array_map($presenter->detail(...), array_reverse($history)),
        ];
    }

    private function statistics(array $schedules): array
    {
        $counts = array_count_values(array_column($schedules, 'status_pengerjaan'));

        $statistics = ['total_jadwal' => count($schedules)];
        foreach (JsonStorageService::SCHEDULE_STATUSES as $status) {
            $statistics["total_{$status}"] = $counts[$status] ?? 0;
        }

        return $statistics;
    }
}
