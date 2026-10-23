<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Validation;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ValidDateRangeValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidDateRange) {
            throw new UnexpectedTypeException($constraint, ValidDateRange::class);
        }

        if (!is_object($value)) {
            return;
        }

        $startField = $constraint->startField;
        $endField = $constraint->endField;
        $dateFormat = $constraint->dateFormat;

        // Use array_key_exists() to avoid Xdebug branch-coverage issues with property_exists().
        $properties = get_object_vars($value);
        if (
            !array_key_exists($startField, $properties) ||
            !array_key_exists($endField, $properties)
        ) {
            throw new \LogicException(
                'ValidDateRange references properties that do not exist.',
            );
        }

        $startDate = $value->{$startField};
        $endDate = $value->{$endField};

        if (!is_string($startDate) || !is_string($endDate)) {
            return;
        }

        $start = \DateTimeImmutable::createFromFormat("!".$dateFormat, $startDate);
        $end = \DateTimeImmutable::createFromFormat("!".$dateFormat, $endDate);

        if (
            $start === false ||
            $end === false ||
            $start->format($dateFormat) !== $startDate ||
            $end->format($dateFormat) !== $endDate
        ) {
            return;
        }

        if ($start > $end) {
            $this->context
                ->buildViolation($constraint->invalidRangeMessage)
                ->atPath($startField)
                ->addViolation();
        }

        if ($end > new \DateTimeImmutable('today')) {
            $this->context
                ->buildViolation($constraint->futureDateMessage)
                ->atPath($endField)
                ->addViolation();
        }
    }
}
