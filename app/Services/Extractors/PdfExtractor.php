<?php

namespace App\Services\Extractors;

use Smalot\PdfParser\Parser;

class PdfExtractor implements TextExtractor
{
    public function extract(string $filePath): string
    {
        $parser = new Parser;
        $pdf = $parser->parseFile($filePath);

        return $pdf->getText();
    }
}
