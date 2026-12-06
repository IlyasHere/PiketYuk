<?php

namespace App\Http\Controllers;

use App\Http\Resources\JadwalPresenter;
use App\Services\BuktiPiketService;
use App\Services\JsonStorageService;
use App\Services\PeriodePiket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class JadwalController extends ApiController
{
    public function __construct(private readonly JsonStorageService $storage) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('piket_user');
        $snapshot = $this->storage->snapshot('jadwal', 'penghuni', 'tugas', 'users');
        $presenter = new JadwalPresenter($snapshot);
        $records = [];
        foreach ($snapshot['jadwal'] as $jadwal) {
            if ($this->canAccess($jadwal, $user)) {
                $records[] = $presenter->detail($jadwal);
            }
        }

        return $this->respond('Daftar jadwal piket.', $records);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $idJadwal = $this->recordId($id);
        $user = $request->attributes->get('piket_user');
        $snapshot = $this->storage->snapshot('jadwal', 'penghuni', 'tugas', 'users');
        foreach ($snapshot['jadwal'] as $jadwal) {
            if ($jadwal['id_jadwal'] === $idJadwal && $this->canAccess($jadwal, $user)) {
                return $this->respond('Detail jadwal piket.', $this->present($jadwal, $snapshot));
            }
        }

        abort(404);
    }

    public function store(Request $request): JsonResponse
    {
        $createdBy = $request->attributes->get('piket_user')['id_user'];
        $jadwal = $this->storage->create('jadwal', function (array $documents) use ($request, $createdBy): array {
            return $this->attributes($request, $documents) + ['created_by' => $createdBy];
        }, $this->present(...));

        return $this->respond('Jadwal piket berhasil dibuat.', $jadwal, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $jadwal = $this->storage->update(
            'jadwal',
            $this->recordId($id),
            function (array $record, array $documents) use ($request): array {
                $attributes = $this->attributes($request, $documents);
                if ($record['bukti_foto'] !== null) {
                    if ($attributes['tanggal_piket'] === PeriodePiket::awal($record['tanggal_piket'])->toDateString()) {
                        $attributes['tanggal_piket'] = $record['tanggal_piket'];
                    }
                    abort_if(array_diff_assoc($attributes, $record) !== [],
                        409, 'Penghuni, tugas, dan periode jadwal yang sudah memiliki bukti tidak dapat diubah.');
                }

                return $attributes;
            },
            $this->present(...),
        );
        abort_if($jadwal === null, 404);

        return $this->respond('Jadwal piket berhasil diperbarui.', $jadwal);
    }

    public function destroy(string $id, BuktiPiketService $bukti): JsonResponse
    {
        $idJadwal = $this->recordId($id);
        $path = null;
        $deleted = $this->storage->delete('jadwal', $idJadwal, static function (array $record) use (&$path): void {
            $path = $record['bukti_foto'];
        });
        abort_unless($deleted, 404);
        $bukti->remove($idJadwal, $path);

        return $this->respond('Jadwal piket berhasil dihapus.');
    }

    private function attributes(Request $request, array $documents): array
    {
        $data = $this->payload($request, [
            'id_penghuni' => ['required', 'integer:strict', 'min:1'],
            'id_tugas' => ['required', 'integer:strict', 'min:1'],
            'tanggal_piket' => ['required', 'string', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
        ], [
            'id_penghuni' => 'ID penghuni',
            'id_tugas' => 'ID tugas',
            'tanggal_piket' => 'Periode piket',
        ], strict: true);

        $errors = [];
        foreach (['penghuni', 'tugas'] as $entity) {
            $field = "id_{$entity}";
            if (! in_array($data[$field], array_column($documents[$entity]['records'], $field), true)) {
                $errors[$field] = "Data {$entity} tidak ditemukan.";
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $data['tanggal_piket'] = PeriodePiket::awal($data['tanggal_piket'])->toDateString();

        return $data;
    }

    private function canAccess(array $jadwal, array $user): bool
    {
        return $user['role'] === 'pengelola' || $jadwal['id_penghuni'] === $user['id_penghuni'];
    }

    private function present(array $jadwal, array $snapshot): array
    {
        return JadwalPresenter::fromSnapshot($jadwal, $snapshot);
    }
}
