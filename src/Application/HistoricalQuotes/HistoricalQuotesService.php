<?php

declare(strict_types=1);

namespace App\Application\HistoricalQuotes;

use App\Application\Contract\CompanySearchInterface;
use App\Application\Contract\HistoricalQuotesRepositoryInterface;
use App\Application\Exception\CompanyNotFoundException;

final readonly class HistoricalQuotesService
{
    public function __construct(
        private CompanySearchInterface $companySearch,
        private HistoricalQuotesRepositoryInterface $quotesRepository,
    ) {
    }

    public function getHistoricalQuotes(
        string $symbol,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
    ): array {
        $company = $this->companySearch->findBySymbol($symbol);

        if ($company === null) {
            throw new CompanyNotFoundException('Unknown company symbol.');
        }

        $quotes = $this->quotesRepository->getHistoricalQuotes(
            $company->symbol,
            $startDate,
            $endDate,
        );

        return [
            'company' => $company,
            'quotes' => $quotes,
        ];
    }
}
