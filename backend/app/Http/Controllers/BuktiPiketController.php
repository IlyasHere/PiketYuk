<?php

namespace App\Http\Controllers;

use App\Http\Resources\JadwalPresenter;
use App\Services\BuktiPiketService;
use App\Services\JsonStorageService;
use App\Services\PeriodePiket;
use App\Services\StatusPiket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BuktiPiketController extends ApiController
{
    public function __construct(
        private readonly JsonStorageService $storage,
        private readonly BuktiPiketService $bukti,
    ) {}

    public function show(Request $request, string $id): StreamedResponse
    {
        $idJadwal = $this->recordId($id);
        $user = $request->attributes->get('piket_user');
        $jadwal = $this->storage->find('jadwal', $idJadwal);
        abort_if($jadwal === null || ($user['role'] !== 'pengelola' && $jadwal['id_penghuni'] !== $user['id_penghuni']), 404);

        $path = $jadwal['bukti_foto'];
        $mimeType = $this->bukti->mimeType($idJadwal, $path);
        abort_if($mimeType === null, 404);
        $stream = $this->bukti->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $idJadwal = $this->recordId($id);
        $idPenghuni = $request->attributes->get('piket_user')['id_penghuni'];
        $newPath = null;
        $oldPath = null;

        try {
            $jadwal = $this->storage->update('jadwal', $idJadwal, function (array $record) use (
                $request, $idJadwal, $idPenghuni, &$newPath, &$oldPath,
            ): ?array {
                if ($record['id_penghuni'] !== $idPenghuni) {
                    return null;
                }
                $status = StatusPiket::dariJadwal($record);
                abort_unless(in_array($status, [StatusPiket::BELUM_DIKERJAKAN, StatusPiket::DITOLAK], true),
                    409, 'Bukti baru hanya dapat dikirim untuk piket yang belum dikerjakan atau bukti yang ditolak.');
                if ($status === StatusPiket::BELUM_DIKERJAKAN) {
                    PeriodePiket::pastikanAktif($record['tanggal_piket']);
                }

                $file = Validator::make($request->all(), [
                    'bukti_foto' => ['bail', 'required', 'file', 'max:2048', 'mimetypes:image/jpeg,image/png'],
                ], [
                    'bukti_foto.required' => 'Foto bukti wajib diunggah.',
                    'bukti_foto.file' => 'Unggah satu file foto bukti.',
                    'bukti_foto.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
                    'bukti_foto.max' => 'Ukuran foto maksimal 2 MB.',
                    'bukti_foto.mimetypes' => 'Bukti harus berupa foto JPG, JPEG, atau PNG.',
                ])->validate()['bukti_foto'];

                $oldPath = $record['bukti_foto'];
                $newPath = $this->bukti->pathFor($idJadwal, $file);
                $this->bukti->store($newPath, $file);

                return [
                    'bukti_foto' => $newPath,
                    'status_pengerjaan' => StatusPiket::MENUNGGU_VERIFIKASI,
                    'submitted_at' => Carbon::now('UTC')->toIso8601ZuluString(),
                    'verified_at' => null,
                    'verified_by' => null,
                    'catatan_verifikasi' => null,
                ];
            }, JadwalPresenter::fromSnapshot(...));
        } catch (Throwable $exception) {
            $this->bukti->remove($idJadwal, $newPath);
            throw $exception;
        }

        abort_if($jadwal === null, 404);
        $this->bukti->remove($idJadwal, $oldPath);

        return $this->respond('Foto bukti berhasil dikirim. Menunggu verifikasi pengelola.', $jadwal, 201);
    }

    public function verify(Request $request, string $id): JsonResponse
    {
        $idJadwal = $this->recordId($id);
        $idPengelola = $request->attributes->get('piket_user')['id_user'];
        $jadwal = $this->storage->update('jadwal', $idJadwal, function (array $record) use ($request, $idJadwal, $idPengelola): array {
            abort_unless($record['status_pengerjaan'] === StatusPiket::MENUNGGU_VERIFIKASI,
                409, 'Jadwal ini tidak sedang menunggu verifikasi.');

            $data = $this->payload($request, [
                'keputusan' => ['required', 'string', 'in:setujui,tolak'],
                'versi_bukti' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
                'catatan_verifikasi' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:500'],
            ], [
                'keputusan' => 'Keputusan',
                'versi_bukti' => 'Versi bukti',
                'catatan_verifikasi' => 'Catatan verifikasi',
            ], strict: true);
            abort_unless($this->bukti->exists($idJadwal, $record['bukti_foto']), 409, 'File bukti tidak ditemukan.');
            abort_unless(hash_equals(BuktiPiketService::version($record['bukti_foto']), $data['versi_bukti']),
                409, 'Bukti telah berubah. Muat ulang jadwal sebelum memverifikasi.');

            return [
                'status_pengerjaan' => $data['keputusan'] === 'setujui' ? StatusPiket::SELESAI : StatusPiket::DITOLAK,
                'verified_by' => $idPengelola,
                'verified_at' => Carbon::now('UTC')->toIso8601ZuluString(),
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ];
        }, JadwalPresenter::fromSnapshot(...));
        abort_if($jadwal === null, 404);

        return $this->respond('Verifikasi bukti piket disimpan.', $jadwal);
    }
}
