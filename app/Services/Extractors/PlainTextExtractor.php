<?php

namespace App\Services\Extractors;

class PlainTextExtractor implements TextExtractor
{
    public function extract(string $filePath): string
    {
        return file_get_contents($filePath);
    }
}
