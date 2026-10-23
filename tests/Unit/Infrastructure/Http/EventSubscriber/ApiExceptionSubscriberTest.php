<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\EventSubscriber;

use App\Application\Exception\CompanyDirectoryUnavailableException;
use App\Application\Exception\CompanyNotFoundException;
use App\Application\Exception\HistoricalQuotesUnavailableException;
use App\Infrastructure\Http\EventSubscriber\ApiExceptionSubscriber;
use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ApiExceptionSubscriberTest extends TestCase
{
    private function handleException(\Throwable $exception): Response
    {
        $event = new ExceptionEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create('/api/historical-quotes'),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );

        new ApiExceptionSubscriber()->onKernelException($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame(
            'application/json',
            $response->headers->get('Content-Type'),
        );

        return $response;
    }

    /**
     * @throws JsonException
     */
    private function assertErrorResponse(
        Response $response,
        int $status,
        string $message,
    ): void {
        self::assertSame($status, $response->getStatusCode());
        self::assertSame(
            ['error' => $message],
            json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public static function applicationExceptions(): array
    {
        return [
            'unknown company' => [
                new CompanyNotFoundException('Internal details'),
                422,
                'Unknown company symbol.',
            ],
            'company directory unavailable' => [
                new CompanyDirectoryUnavailableException('Internal details'),
                503,
                'Company directory temporarily unavailable.',
            ],
            'historical quotes unavailable' => [
                new HistoricalQuotesUnavailableException('Internal details'),
                503,
                'Historical quotes temporarily unavailable.',
            ],
        ];
    }

    /**
     * @throws JsonException
     */
    #[DataProvider('applicationExceptions')]
    public function testHandlesApplicationException(
        \Throwable $exception,
        int $status,
        string $message,
    ): void {
        $response = $this->handleException($exception);

        $this->assertErrorResponse($response, $status, $message);
    }

    /**
     * @throws JsonException
     */
    public function testHandlesUnexpectedException(): void
    {
        $response = $this->handleException(
            new \RuntimeException('Sensitive internal details'),
        );

        $this->assertErrorResponse(
            $response,
            500,
            'Internal server error',
        );
    }

    /**
     * @throws JsonException
     */
    public function testHandlesHttpExceptionWithPredefinedMessage(): void
    {
        $response = $this->handleException(
            new HttpException(404, 'Resource not found'),
        );

        $this->assertErrorResponse(
            $response,
            404,
            'Not Found',
        );
    }

    /**
     * @throws JsonException
     */
    public function testHandlesUnknownHttpStatus(): void
    {
        $response = $this->handleException(
            new HttpException(499),
        );

        $this->assertErrorResponse($response, 499, 'Request failed');
    }

    /**
     * @throws JsonException
     */
    public function testHandlesServiceUnavailableStatus(): void
    {
        $response = $this->handleException(
            new HttpException(503),
        );

        $this->assertErrorResponse($response, 503, 'Service temporarily unavailable');
    }

    public function testSubscribedEvents(): void
    {
        self::assertSame(
            [
                KernelEvents::EXCEPTION => ['onKernelException', -10],
            ],
            ApiExceptionSubscriber::getSubscribedEvents(),
        );
    }

    /**
     * @throws JsonException
     */
    public function testValidationFailedException(): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation(
                'This value should not be blank.',
                null,
                [],
                null,
                'symbol',
                '',
            ),
            new ConstraintViolation(
                'This value is not a valid email address.',
                null,
                [],
                null,
                'email',
                'invalid-email',
            ),
        ]);

        $validationException = new ValidationFailedException(
            new \stdClass(),
            $violations,
        );

        $exception = new HttpException(
            422,
            'Validation failed',
            $validationException,
        );

        $response = $this->handleException($exception);

        self::assertSame(422, $response->getStatusCode());

        self::assertSame(
            [
                'error' => 'Unprocessable Content',
                'violations' => [
                    [
                        'field' => 'symbol',
                        'message' => 'This value should not be blank.',
                    ],
                    [
                        'field' => 'email',
                        'message' => 'This value is not a valid email address.',
                    ],
                ],
            ],
            json_decode(
                $response->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            ),
        );
    }
}
