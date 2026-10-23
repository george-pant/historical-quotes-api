<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Controller;

use App\Application\Contract\CompanySearchInterface;
use App\Application\Contract\HistoricalQuotesRepositoryInterface;
use App\Application\HistoricalQuotes\HistoricalQuotesCsvGenerator;
use App\Application\HistoricalQuotes\HistoricalQuotesEmail;
use App\Application\HistoricalQuotes\HistoricalQuotesService;
use App\Domain\Company;
use App\Domain\HistoricalQuote;
use App\Infrastructure\Http\Controller\HistoricalQuotesController;
use App\Infrastructure\Http\Request\HistoricalQuotesRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class HistoricalQuotesControllerTest extends TestCase
{
    /**
     * @throws \JsonException
     */
    public function testSuccessfulResponse(): void
    {
        $companySearch = $this->createMock(CompanySearchInterface::class);
        $quotesRepository = $this->createMock(HistoricalQuotesRepositoryInterface::class);
        $csvGenerator = new HistoricalQuotesCsvGenerator();
        $emailComposer = new HistoricalQuotesEmail('sender@example.com');
        $mailer = $this->createMock(MailerInterface::class);

        $companySearch->expects(self::once())
            ->method('findBySymbol')
            ->with('AAPL')
            ->willReturn(new Company('AAPL', 'Apple Inc.'));

        $quotesRepository->expects(self::once())
            ->method('getHistoricalQuotes')
            ->willReturn([
                new HistoricalQuote(
                    new \DateTimeImmutable('2025-01-02'),
                    100.25,
                    110,
                    95,
                    105,
                    1000000,
                ),
            ]);

        $service = new HistoricalQuotesService($companySearch, $quotesRepository);

        $mailer->expects(self::once())
            ->method('send')
            ->with(self::isInstanceOf(Email::class));

        $controller = new HistoricalQuotesController($service, $csvGenerator, $emailComposer, $mailer);

        $request = new HistoricalQuotesRequest(
            'AAPL',
            '2025-01-01',
            '2025-01-31',
            'test@example.com',
        );

        $response = $controller($request);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        self::assertSame([
            'company' => [
                'symbol' => 'AAPL',
                'name' => 'Apple Inc.',
            ],
            'quotes' => [
                [
                    'date' => '2025-01-02',
                    'open' => 100.25,
                    'high' => 110,
                    'low' => 95,
                    'close' => 105,
                    'volume' => 1000000,
                ],
            ],
        ], json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }
}
