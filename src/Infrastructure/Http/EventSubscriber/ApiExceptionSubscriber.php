<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\EventSubscriber;

use App\Application\Exception\CompanyDirectoryUnavailableException;
use App\Application\Exception\CompanyNotFoundException;
use App\Application\Exception\HistoricalQuotesUnavailableException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', -10],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $applicationError = $this->getApplicationError($exception);

        if ($applicationError !== null) {
            [$status, $message] = $applicationError;
        } else {
            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : Response::HTTP_INTERNAL_SERVER_ERROR;

            $message = match ($status) {
                500 => 'Internal server error',
                502, 503, 504 => 'Service temporarily unavailable',
                default => Response::$statusTexts[$status] ?? 'Request failed',
            };
        }

        $data = ['error' => $message];

        $previous = $exception->getPrevious();

        if ($previous instanceof ValidationFailedException) {
            $data['violations'] = [];

            foreach ($previous->getViolations() as $violation) {
                $data['violations'][] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }
        }

        $headers = $exception instanceof HttpExceptionInterface
            ? $exception->getHeaders()
            : [];

        $event->setResponse(new JsonResponse($data, $status, $headers));
    }

    /**
     * @return array{int, string}|null
     */
    private function getApplicationError(\Throwable $exception): ?array
    {
        return match (true) {
            $exception instanceof CompanyNotFoundException => [
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'Unknown company symbol.',
            ],

            $exception instanceof CompanyDirectoryUnavailableException => [
                Response::HTTP_SERVICE_UNAVAILABLE,
                'Company directory temporarily unavailable.',
            ],

            $exception instanceof HistoricalQuotesUnavailableException => [
                Response::HTTP_SERVICE_UNAVAILABLE,
                'Historical quotes temporarily unavailable.',
            ],

            default => null,
        };
    }
}
