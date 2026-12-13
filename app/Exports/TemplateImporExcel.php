<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class TemplateImporExcel implements FromArray, WithColumnFormatting, WithHeadings
{
    /**
     * @param  array<int, string>  $kolom
     */
    public function __construct(private array $kolom) {}

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return $this->kolom;
    }

    public function columnFormats(): array
    {
        $format = [];
        foreach ($this->kolom as $index => $namaKolom) {
            $kolomExcel = Coordinate::stringFromColumnIndex($index + 1);
            $format[$kolomExcel] = in_array($namaKolom, ['Periode Mulai', 'Periode Selesai'], true)
                ? 'yyyy-mm-dd'
                : NumberFormat::FORMAT_TEXT;
        }

        return $format;
    }
}
