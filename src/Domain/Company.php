<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Company
{
    public function __construct(
        public string $symbol,
        public string $name,
    ) {
    }
}
