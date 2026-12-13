<?php

namespace App\Imports;

use DateTimeImmutable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class NormalisasiTanggalExcel
{
    public static function ubah(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        if (is_numeric($nilai)) {
            $serial = (float) $nilai;
            if ($serial >= 20000 && $serial <= 100000) {
                return ExcelDate::excelToDateTimeObject($serial)->format('Y-m-d');
            }

            return (string) $nilai;
        }

        if (!is_string($nilai)) {
            return null;
        }

        $nilai = trim($nilai);
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $tanggal = DateTimeImmutable::createFromFormat($format, $nilai);
            $kesalahan = DateTimeImmutable::getLastErrors();
            if (
                $tanggal !== false
                && ($kesalahan === false || ($kesalahan['warning_count'] === 0 && $kesalahan['error_count'] === 0))
            ) {
                return $tanggal->format('Y-m-d');
            }
        }

        return $nilai;
    }
}
