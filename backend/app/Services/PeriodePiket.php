<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class PeriodePiket
{
    public const TIMEZONE = 'Asia/Jakarta';

    public static function awal(string $tanggal): CarbonImmutable
    {
        return CarbonImmutable::parse($tanggal, self::TIMEZONE)->startOfWeek(CarbonInterface::MONDAY);
    }

    public static function pastikanAktif(string $tanggal): void
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->toDateString();
        abort_unless(self::awal($tanggal)->equalTo(self::awal($today)),
            409, 'Pengerjaan piket hanya dapat dilakukan selama periode jadwal (Senin–Minggu WIB).');
    }
}
