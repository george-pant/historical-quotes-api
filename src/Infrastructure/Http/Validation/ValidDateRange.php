<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Validation;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidDateRange extends Constraint
{
    public string $invalidRangeMessage = 'Start date must not be after end date.';
    public string $futureDateMessage = 'End date must not be in the future.';

    public function __construct(
        public string $startField,
        public string $endField,
        public string $dateFormat = 'Y-m-d',
    ) {
        parent::__construct();
    }

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
