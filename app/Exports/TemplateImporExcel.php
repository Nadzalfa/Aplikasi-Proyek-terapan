<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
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
        foreach (range('A', chr(ord('A') + count($this->kolom) - 1)) as $kolom) {
            $format[$kolom] = NumberFormat::FORMAT_TEXT;
        }

        return $format;
    }
}
