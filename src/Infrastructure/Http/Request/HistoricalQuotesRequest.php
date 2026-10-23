<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Request;

use App\Infrastructure\Http\Validation\ValidDateRange;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidDateRange(startField: 'startDate', endField: 'endDate')]
final readonly class HistoricalQuotesRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Regex(
            pattern: '/^[A-Z][A-Z0-9.]*$/',
            message: 'Symbol must contain only uppercase letters, numbers, or dots.',
        )]
        public string $symbol,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $startDate,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $endDate,
        #[Assert\NotBlank]
        #[Assert\Email]
        public string $email,
    ) {
    }

    /**
     * @throws \DateMalformedStringException
     */
    public function getStartDateTime(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->startDate);
    }

    /**
     * @throws \DateMalformedStringException
     */
    public function getEndDateTime(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->endDate);
    }
}
