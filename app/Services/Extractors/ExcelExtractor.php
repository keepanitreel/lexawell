<?php

namespace App\Services\Extractors;

use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelExtractor implements TextExtractor
{
    public function extract(string $filePath): string
    {
        $spreadsheet = IOFactory::load($filePath);
        $lines = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            foreach ($sheet->toArray() as $row) {
                $values = array_map(fn ($cell) => (string) ($cell ?? ''), $row);
                $lines[] = implode(', ', $values);
            }
        }

        return implode("\n", $lines);
    }
}
