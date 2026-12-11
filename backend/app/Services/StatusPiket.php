<?php

namespace App\Services;

class StatusPiket
{
    public const BELUM_DIKERJAKAN = 'belum_dikerjakan';

    public const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const DITOLAK = 'ditolak';

    public const SELESAI = 'selesai';

    public const SEMUA = [self::BELUM_DIKERJAKAN, self::MENUNGGU_VERIFIKASI, self::DITOLAK, self::SELESAI];

    public static function dariJadwal(array $jadwal): string
    {
        $status = $jadwal['status_pengerjaan'];

        return $status === 'sedang_dikerjakan' ? self::BELUM_DIKERJAKAN : $status;
    }
}
