<?php

namespace App\Http\Resources;

use App\Services\BuktiPiketService;
use App\Services\StatusPiket;
use Illuminate\Support\Arr;

class JadwalPresenter
{
    private readonly array $penghuni;
    private readonly array $tugas;
    private readonly array $pengelola;

    public function __construct(array $snapshot)
    {
        $this->penghuni = array_column($snapshot['penghuni'], null, 'id_penghuni');
        $this->tugas = array_column($snapshot['tugas'], null, 'id_tugas');
        $this->pengelola = array_column($snapshot['users'], null, 'id_user');
    }

    public function detail(array $jadwal): array
    {
        $jadwal['status_pengerjaan'] = StatusPiket::dariJadwal($jadwal);
        if ($jadwal['bukti_foto'] !== null) {
            $jadwal['versi_bukti'] = BuktiPiketService::version($jadwal['bukti_foto']);
            $jadwal['bukti_foto'] = '/api/jadwal/'.$jadwal['id_jadwal'].'/bukti';
        }

        return $jadwal + [
            'penghuni' => Arr::only($this->penghuni[$jadwal['id_penghuni']], ['id_penghuni', 'nama_penghuni', 'nomor_kamar']),
            'tugas' => Arr::only($this->tugas[$jadwal['id_tugas']], ['id_tugas', 'nama_tugas', 'deskripsi_tugas', 'lokasi_tugas']),
            'pengelola' => Arr::only($this->pengelola[$jadwal['created_by']], ['id_user', 'nama']),
        ];
    }

    public static function fromSnapshot(array $jadwal, array $snapshot): array
    {
        return (new self($snapshot))->detail($jadwal);
    }

    public function bersama(array $jadwal): array
    {
        return [
            'tanggal_piket' => $jadwal['tanggal_piket'],
            'status_pengerjaan' => StatusPiket::dariJadwal($jadwal),
            'tugas' => Arr::only($this->tugas[$jadwal['id_tugas']], ['id_tugas', 'nama_tugas', 'lokasi_tugas']),
        ];
    }
}
