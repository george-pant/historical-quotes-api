<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Contract\CompanySearchInterface;
use App\Application\Contract\HistoricalQuotesRepositoryInterface;
use App\Application\Exception\CompanyNotFoundException;
use App\Application\HistoricalQuotes\HistoricalQuotesService;
use App\Domain\Company;
use App\Domain\HistoricalQuote;
use PHPUnit\Framework\TestCase;

final class HistoricalQuotesServiceTest extends TestCase
{
    public function testGetsHistoricalQuotes(): void
    {
        $startDate = new \DateTimeImmutable('2026-10-15');
        $endDate = new \DateTimeImmutable('2026-10-20');

        $company = new Company('GOOG', 'Google Inc.');

        $quotes = [
            new HistoricalQuote(
                date: new \DateTimeImmutable('2026-10-15'),
                open: 240.0,
                high: 245.0,
                low: 238.0,
                close: 243.0,
                volume: 2000000,
            ),
        ];

        $companySearch = $this->createMock(CompanySearchInterface::class);

        $companySearch
            ->expects(self::once())
            ->method('findBySymbol')
            ->with('GOOG')
            ->willReturn($company);

        $quotesRepository = $this->createMock(HistoricalQuotesRepositoryInterface::class);

        $quotesRepository
            ->expects(self::once())
            ->method('getHistoricalQuotes')
            ->with('GOOG', $startDate, $endDate)
            ->willReturn($quotes);

        $service = new HistoricalQuotesService(
            $companySearch,
            $quotesRepository,
        );

        $result = $service->getHistoricalQuotes(
            'GOOG',
            $startDate,
            $endDate,
        );

        self::assertSame($company, $result['company']);
        self::assertSame($quotes, $result['quotes']);
    }

    public function testThrowsExceptionForUnknownSymbol(): void
    {
        $companySearch = $this->createMock(CompanySearchInterface::class);

        $companySearch
            ->expects(self::once())
            ->method('findBySymbol')
            ->with('INVALID')
            ->willReturn(null);

        $quotesRepository = $this->createMock(HistoricalQuotesRepositoryInterface::class);

        $quotesRepository
            ->expects(self::never())
            ->method('getHistoricalQuotes');

        $service = new HistoricalQuotesService(
            $companySearch,
            $quotesRepository,
        );

        $this->expectException(CompanyNotFoundException::class);
        $this->expectExceptionMessageIs('Unknown company symbol.');

        $service->getHistoricalQuotes(
            'INVALID',
            new \DateTimeImmutable('2026-10-15'),
            new \DateTimeImmutable('2026-10-20'),
        );
    }
}
