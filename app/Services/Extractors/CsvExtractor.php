<?php

namespace App\Services\Extractors;

class CsvExtractor implements TextExtractor
{
    public function extract(string $filePath): string
    {
        $lines = [];
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new \RuntimeException("Unable to open file: {$filePath}");
        }

        while (($row = fgetcsv($handle)) !== false) {
            $lines[] = implode(', ', $row);
        }

        fclose($handle);

        return implode("\n", $lines);
    }
}
