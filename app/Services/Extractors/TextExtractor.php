<?php

namespace App\Services\Extractors;

interface TextExtractor
{
    public function extract(string $filePath): string;
}
