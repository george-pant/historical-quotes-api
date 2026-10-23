<?php

declare(strict_types=1);

namespace App\Application\HistoricalQuotes;

use Symfony\Component\Mime\Email;

final readonly class HistoricalQuotesEmail
{
    public function __construct(
        private string $sender,
    ) {
    }

    public function create(
        string             $recipient,
        string             $companyName,
        \DateTimeImmutable $from,
        \DateTimeImmutable $to,
        string             $csv,
    ): Email {
        $timestamp = new \DateTimeImmutable()->format('Y_m_d_His');

        return new Email()
            ->from($this->sender)
            ->to($recipient)
            ->subject($companyName . ' - Historical Quotes Report')
            ->text(sprintf(
                'Please find the requested historical quotes attached for the period: From %s to %s.',
                $from->format('Y-m-d'),
                $to->format('Y-m-d'),
            ))
            ->attach($csv, "report-quotes-{$timestamp}.csv", 'text/csv');
    }
}
