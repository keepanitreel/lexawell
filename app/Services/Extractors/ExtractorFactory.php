<?php

namespace App\Services\Extractors;

class ExtractorFactory
{
    /**
     * @var array<string, class-string<TextExtractor>>
     */
    private static array $mimeMap = [
        'application/pdf' => PdfExtractor::class,
        'text/plain' => PlainTextExtractor::class,
        'text/markdown' => PlainTextExtractor::class,
        'application/json' => PlainTextExtractor::class,
        'text/csv' => CsvExtractor::class,
        'application/vnd.ms-excel' => ExcelExtractor::class,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ExcelExtractor::class,
    ];

    public static function make(string $mimeType): TextExtractor
    {
        $class = self::$mimeMap[$mimeType] ?? null;

        if ($class === null) {
            throw new \InvalidArgumentException("No extractor available for mime type: {$mimeType}");
        }

        return new $class;
    }
}
