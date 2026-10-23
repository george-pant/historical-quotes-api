<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contract\HistoricalQuotesRepositoryInterface;
use App\Application\Exception\HistoricalQuotesUnavailableException;
use App\Domain\HistoricalQuote;

final readonly class JsonHistoricalQuotesRepository implements HistoricalQuotesRepositoryInterface
{
    public function __construct(
        private string $filePath,
    ) {
    }

    /**
     * Returns historical quotes ordered by date ascending.
     *
     * @return list<HistoricalQuote>
     * @throws \DateMalformedStringException
     */
    public function getHistoricalQuotes(
        string $symbol,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
    ): array {
        $data = $this->loadData();
        $quotes = [];

        foreach ($data[$symbol] ?? [] as $item) {
            $date = new \DateTimeImmutable($item['date']);

            if ($date < $startDate || $date > $endDate) {
                continue;
            }

            $quotes[] = new HistoricalQuote(
                date: $date,
                open: (float) $item['open'],
                high: (float) $item['high'],
                low: (float) $item['low'],
                close: (float) $item['close'],
                volume: (int) $item['volume'],
            );
        }

        usort(
            $quotes,
            static fn (HistoricalQuote $a, HistoricalQuote $b): int =>
                $a->date <=> $b->date,
        );

        return $quotes;
    }

    private function loadData(): array
    {
        if (!is_readable($this->filePath)) {
            throw new HistoricalQuotesUnavailableException(
                'JSON quotes repository file is not readable.',
            );
        }

        $json = file_get_contents($this->filePath);

        if ($json === false) {
            throw new HistoricalQuotesUnavailableException(
                'Failed to read JSON quotes repository file.',
            );
        }

        try {
            return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new HistoricalQuotesUnavailableException(
                'Invalid JSON in quotes repository.',
                previous: $e,
            );
        }
    }


}
