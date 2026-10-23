<?php

declare(strict_types=1);

namespace App\Application\HistoricalQuotes;

use App\Domain\HistoricalQuote;
use Symfony\Component\Serializer\Encoder\CsvEncoder;

final class HistoricalQuotesCsvGenerator
{
    /**
     * @param HistoricalQuote[] $quotes
     */
    public function generate(array $quotes): string
    {
        $rows = array_map(
            static fn (HistoricalQuote $quote): array => [
                'Date' => $quote->date->format('Y-m-d'),
                'Open' => $quote->open,
                'High' => $quote->high,
                'Low' => $quote->low,
                'Close' => $quote->close,
                'Volume' => $quote->volume,
            ],
            $quotes,
        );

        return new CsvEncoder()->encode($rows, 'csv', [
            'csv_headers' => [
                'Date', 'Open', 'High', 'Low', 'Close', 'Volume',
            ],
        ]);
    }
}
