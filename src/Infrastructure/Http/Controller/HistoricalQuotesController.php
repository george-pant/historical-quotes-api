<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller;

use App\Application\HistoricalQuotes\HistoricalQuotesCsvGenerator;
use App\Application\HistoricalQuotes\HistoricalQuotesEmail;
use App\Application\HistoricalQuotes\HistoricalQuotesService;
use App\Infrastructure\Http\Request\HistoricalQuotesRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;

final readonly class HistoricalQuotesController
{
    public function __construct(
        private HistoricalQuotesService $historicalQuotesService,
        private historicalQuotesCsvGenerator $historicalQuotesCsvGenerator,
        private historicalQuotesEmail $historicalQuotesEmail,
        private MailerInterface $mailer,
    ) {
    }

    /**
     * @throws TransportExceptionInterface
     */
    #[Route('/api/historical-quotes', name: 'historical_quotes', methods: ['POST'])]
    public function __invoke(
        #[MapRequestPayload]
        HistoricalQuotesRequest $request,
    ): JsonResponse {

        $from = $request->getStartDateTime();
        $to = $request->getEndDateTime();

        $result = $this->historicalQuotesService->getHistoricalQuotes($request->symbol, $from, $to);

        $csv = $this->historicalQuotesCsvGenerator->generate($result['quotes']);

        $emailMessage = $this->historicalQuotesEmail->create($request->email, $result['company']->name, $from, $to, $csv);

        $this->mailer->send($emailMessage);

        return new JsonResponse([
            'company' => [
                'symbol' => $result['company']->symbol,
                'name' => $result['company']->name,
            ],
            'quotes' => array_map(
                static fn ($quote): array => [
                    'date' => $quote->date->format('Y-m-d'),
                    'open' => $quote->open,
                    'high' => $quote->high,
                    'low' => $quote->low,
                    'close' => $quote->close,
                    'volume' => $quote->volume,
                ],
                $result['quotes'],
            ),
        ]);
    }
}
