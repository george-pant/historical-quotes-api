<?php

declare(strict_types=1);

namespace App\Test\Unit\Infrastructure\Persistence;

use App\Application\Exception\HistoricalQuotesUnavailableException;
use App\Infrastructure\Persistence\JsonHistoricalQuotesRepository;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../Support/FileGetContentsMock.php';

final class JsonHistoricalQuotesRepositoryTest extends TestCase
{
    private string $filePath;

    protected function setUp(): void
    {
        $this->filePath = tempnam(sys_get_temp_dir(), 'quotes_');
    }

    protected function tearDown(): void
    {
        if (is_file($this->filePath)) {
            unlink($this->filePath);
        }
    }

    public function testGetsHistoricalQuotes(): void
    {
        file_put_contents($this->filePath, json_encode([
            'GOOG' => [
                [
                    'date' => '2026-10-20',
                    'open' => 250.0,
                    'high' => 255.0,
                    'low' => 248.0,
                    'close' => 253.0,
                    'volume' => 1000000,
                ],
                [
                    'date' => '2026-10-15',
                    'open' => 240.0,
                    'high' => 245.0,
                    'low' => 238.0,
                    'close' => 243.0,
                    'volume' => 2000000,
                ],
                [
                    'date' => '2026-10-10',
                    'open' => 230.0,
                    'high' => 235.0,
                    'low' => 228.0,
                    'close' => 233.0,
                    'volume' => 3000000,
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $repository = new JsonHistoricalQuotesRepository($this->filePath);

        $quotes = $repository->getHistoricalQuotes(
            'GOOG',
            new \DateTimeImmutable('2026-10-15'),
            new \DateTimeImmutable('2026-10-20'),
        );

        self::assertCount(2, $quotes);

        // Verify asc sorting by date.
        self::assertSame('2026-10-15', $quotes[0]->date->format('Y-m-d'));
        self::assertSame('2026-10-20', $quotes[1]->date->format('Y-m-d'));

        // Verify values
        self::assertSame(240.0, $quotes[0]->open);
        self::assertSame(245.0, $quotes[0]->high);
        self::assertSame(238.0, $quotes[0]->low);
        self::assertSame(243.0, $quotes[0]->close);
        self::assertSame(2000000, $quotes[0]->volume);

        // Verify empty result when symbol does not exist
        $nonExistentSymbolQuotes = $repository->getHistoricalQuotes(
            'NONEXISTENT',
            new \DateTimeImmutable('2026-10-15'),
            new \DateTimeImmutable('2026-10-20'),
        );
        self::assertCount(0, $nonExistentSymbolQuotes);

        // Verify empty result when quotes do not exist in provided date range
        $nonExistentDateQuotes = $repository->getHistoricalQuotes(
            'GOOG',
            new \DateTimeImmutable('2026-10-01'),
            new \DateTimeImmutable('2026-10-02'),
        );
        self::assertCount(0, $nonExistentDateQuotes);

    }

    public function testThrowsExceptionOnInvalidJson(): void
    {
        file_put_contents($this->filePath, '{invalid json}');

        $repository = new JsonHistoricalQuotesRepository($this->filePath);

        $this->expectException(HistoricalQuotesUnavailableException::class);
        $this->expectExceptionMessageIs('Invalid JSON in quotes repository.');

        $repository->getHistoricalQuotes(
            'GOOG',
            new \DateTimeImmutable('2026-10-15'),
            new \DateTimeImmutable('2026-10-20'),
        );
    }

    public function testThrowsExceptionOnNonexistentFile(): void
    {
        unlink($this->filePath);

        $repository = new JsonHistoricalQuotesRepository($this->filePath);

        $this->expectException(HistoricalQuotesUnavailableException::class);
        $this->expectExceptionMessageIs('JSON quotes repository file is not readable.');

        $repository->getHistoricalQuotes(
            'GOOG',
            new \DateTimeImmutable('2026-10-15'),
            new \DateTimeImmutable('2026-10-20'),
        );
    }

    public function testThrowsExceptionWhenFileGetContentsFails(): void
    {
        file_put_contents($this->filePath, '{}');

        $GLOBALS['mockFileGetContentsFailure'] = true;

        try {
            $repository = new JsonHistoricalQuotesRepository($this->filePath);

            $this->expectException(HistoricalQuotesUnavailableException::class);
            $this->expectExceptionMessageIs('Failed to read JSON quotes repository file.');

            $repository->getHistoricalQuotes(
                'GOOG',
                new \DateTimeImmutable('2026-10-15'),
                new \DateTimeImmutable('2026-10-20'),
            );
        } finally {
            unset($GLOBALS['mockFileGetContentsFailure']);
        }
    }
}
