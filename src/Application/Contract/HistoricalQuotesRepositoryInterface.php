<?php

declare(strict_types=1);

namespace App\Application\Contract;

use App\Domain\HistoricalQuote;

interface HistoricalQuotesRepositoryInterface
{
    /**
     * @return list<HistoricalQuote>
     */
    public function getHistoricalQuotes(
        string $symbol,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
    ): array;
}
