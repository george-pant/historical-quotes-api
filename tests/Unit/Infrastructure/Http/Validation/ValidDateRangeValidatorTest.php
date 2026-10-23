<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Validation;

use App\Infrastructure\Http\Validation\ValidDateRange;
use App\Infrastructure\Http\Validation\ValidDateRangeValidator;
use LogicException;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

final class ValidDateRangeValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ConstraintValidatorInterface
    {
        return new ValidDateRangeValidator();
    }

    public function testSupplyNonExistentStartDateField(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'ValidDateRange references properties that do not exist.',
        );

        $this->validator->validate(
            (object)['startDate' => '2025-01-01', 'endDate' => '2025-01-31'],
            new ValidDateRange('nonExistentStartDateField', 'endDate'),
        );
    }

    public function testSupplyNonExistentEndDateField(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'ValidDateRange references properties that do not exist.',
        );
        $this->validator->validate(
            (object) ['startDate' => '2025-01-01', 'endDate' => '2025-01-31'],
            new ValidDateRange('startDate', 'nonExistentEndDateField'),
        );
    }

    public function testValidDateRange(): void
    {
        $request = (object) [
            'startDate' => '2025-01-01',
            'endDate' => '2025-01-31',
        ];

        $constraint = new ValidDateRange('startDate', 'endDate');

        self::assertSame(Constraint::CLASS_CONSTRAINT, $constraint->getTargets());

        $this->validator->validate($request, $constraint);

        $this->assertNoViolation();
    }

    public function testStartDateAfterEndDate(): void
    {
        $request = (object) [
            'startDate' => '2025-02-01',
            'endDate' => '2025-01-01',
        ];

        $constraint = new ValidDateRange('startDate', 'endDate');

        $this->validator->validate($request, $constraint);

        $this->buildViolation($constraint->invalidRangeMessage)
            ->atPath('property.path.startDate')
            ->assertRaised();
    }

    public function testFutureEndDate(): void
    {
        $request = (object) [
            'startDate' => '2025-01-01',
            'endDate' => '2999-01-01',
        ];

        $constraint = new ValidDateRange('startDate', 'endDate');

        $this->validator->validate($request, $constraint);

        $this->buildViolation($constraint->futureDateMessage)
            ->atPath('property.path.endDate')
            ->assertRaised();
    }

    public function testNonObjectIsIgnored(): void
    {
        $this->validator->validate(null, new ValidDateRange('startDate', 'endDate'));

        $this->assertNoViolation();
    }

    public function testWrongConstraintType(): void
    {
        $this->expectException(UnexpectedTypeException::class);

        $this->validator->validate(
            (object) ['startDate' => '2025-01-01', 'endDate' => '2025-01-31'],
            new NotBlank(),
        );
    }

    public function testCustomPropertyNames(): void
    {
        $request = (object) [
            'from' => '2025-01-01',
            'to' => '2025-01-31',
        ];

        $this->validator->validate($request, new ValidDateRange('from', 'to'));

        $this->assertNoViolation();
    }

    public function testUnparseableDateIsIgnored(): void
    {
        $request = (object) [
            'startDate' => 'not-a-date',
            'endDate' => '2025-01-31',
        ];

        $this->validator->validate(
            $request,
            new ValidDateRange('startDate', 'endDate'),
        );

        $this->assertNoViolation();
    }

    public function testNonStringDateIsIgnored(): void
    {
        $request = (object) [
            'startDate' => 123,
            'endDate' => '2025-01-31',
        ];

        $this->validator->validate(
            $request,
            new ValidDateRange('startDate', 'endDate'),
        );

        $this->assertNoViolation();
    }

    public function testMissingPropertyThrowsLogicException(): void
    {
        $request = (object) [
            'startDate' => '2025-01-01',
        ];

        $this->expectException(\LogicException::class);

        $this->validator->validate(
            $request,
            new ValidDateRange('startDate', 'endDate'),
        );
    }
}
