<?php

namespace App\Http\Controllers;

use App\Services\JsonStorageService;
use App\Services\RegistrationCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PenghuniController extends ApiController
{
    public function __construct(private readonly JsonStorageService $storage) {}

    public function index(): JsonResponse
    {
        return $this->respond('Daftar penghuni.', $this->profiles());
    }

    public function show(string $id): JsonResponse
    {
        $idPenghuni = $this->recordId($id);
        foreach ($this->profiles() as $penghuni) {
            if ($penghuni['id_penghuni'] === $idPenghuni) {
                return $this->respond('Detail penghuni.', $penghuni);
            }
        }

        abort(404);
    }

    private function profiles(): array
    {
        $documents = $this->storage->documents('penghuni', 'users');
        $linked = array_fill_keys(array_column($documents['users']['records'], 'id_penghuni'), true);
        $invites = (array) ($documents['penghuni']['registration_invites'] ?? []);
        $usedHashes = (array) ($documents['users']['used_invite_hashes'] ?? []);
        $now = Carbon::now('UTC')->getTimestamp();

        return array_map(static function (array $resident) use ($linked, $invites, $usedHashes, $now): array {
            $id = $resident['id_penghuni'];
            $hasAccount = isset($linked[$id]);
            $invite = (array) ($invites[$id] ?? []);
            $active = ! $hasAccount && RegistrationCode::isActive($invite, $usedHashes, $now);

            return $resident + [
                'status_akun' => $hasAccount ? 'aktif' : 'belum_terdaftar',
                'kode_registrasi_aktif' => $active,
                'kode_kedaluwarsa_pada' => $active ? Carbon::createFromTimestampUTC($invite['expires_at'])->toIso8601ZuluString() : null,
            ];
        }, $documents['penghuni']['records']);
    }

    public function store(Request $request): JsonResponse
    {
        $penghuni = $this->storage->create('penghuni', $this->attributes($request));

        return $this->respond('Penghuni berhasil ditambahkan.', $penghuni, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $penghuni = $this->storage->update('penghuni', $this->recordId($id), fn () => $this->attributes($request));
        abort_if($penghuni === null, 404);

        return $this->respond('Penghuni berhasil diperbarui.', $penghuni);
    }

    public function destroy(string $id): JsonResponse
    {
        abort_unless($this->storage->delete('penghuni', $this->recordId($id)), 404);

        return $this->respond('Penghuni berhasil dihapus.');
    }

    private function attributes(Request $request): array
    {
        return $this->payload($request, [
            'nama_penghuni' => ['required', 'string', 'max:100'],
            'nomor_kamar' => ['required', 'string', 'max:20'],
            'nomor_telepon' => ['required', 'string', 'regex:/\A\+?[0-9]{8,15}\z/'],
        ], [
            'nama_penghuni' => 'Nama penghuni',
            'nomor_kamar' => 'Nomor kamar',
            'nomor_telepon' => 'Nomor telepon',
        ]);
    }
}
