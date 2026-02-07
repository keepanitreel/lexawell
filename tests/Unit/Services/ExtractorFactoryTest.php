<?php

use App\Services\Extractors\CsvExtractor;
use App\Services\Extractors\ExcelExtractor;
use App\Services\Extractors\ExtractorFactory;
use App\Services\Extractors\PdfExtractor;
use App\Services\Extractors\PlainTextExtractor;

it('resolves pdf extractor for pdf mime type', function () {
    $extractor = ExtractorFactory::make('application/pdf');

    expect($extractor)->toBeInstanceOf(PdfExtractor::class);
});

it('resolves plain text extractor for text files', function () {
    expect(ExtractorFactory::make('text/plain'))->toBeInstanceOf(PlainTextExtractor::class)
        ->and(ExtractorFactory::make('text/markdown'))->toBeInstanceOf(PlainTextExtractor::class)
        ->and(ExtractorFactory::make('application/json'))->toBeInstanceOf(PlainTextExtractor::class);
});

it('resolves csv extractor for csv files', function () {
    $extractor = ExtractorFactory::make('text/csv');

    expect($extractor)->toBeInstanceOf(CsvExtractor::class);
});

it('resolves excel extractor for spreadsheet files', function () {
    expect(ExtractorFactory::make('application/vnd.ms-excel'))->toBeInstanceOf(ExcelExtractor::class)
        ->and(ExtractorFactory::make('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))->toBeInstanceOf(ExcelExtractor::class);
});

it('throws exception for unsupported mime type', function () {
    ExtractorFactory::make('video/mp4');
})->throws(InvalidArgumentException::class, 'No extractor available for mime type: video/mp4');
