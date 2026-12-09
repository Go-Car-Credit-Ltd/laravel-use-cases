<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Handlers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Exceptions\UseCaseExceptionHandler;

/**
 * Replaces what error_handler_mode 'wrapper' used to do: decorate the package handler's
 * response, here by adding the exception's message.
 */
final class RecordingExceptionHandler implements UseCaseExceptionHandler
{
    public function __construct(private readonly PackageExceptionHandler $package)
    {
    }

    public function handle(Throwable $exception, array $data, Request $request): JsonResponse
    {
        $response = $this->package->handle($exception, $data, $request);

        /** @var array<string, mixed> $body */
        $body = $response->getData(true);
        $body['recorded'] = $exception->getMessage();

        return $response->setData($body);
    }
}
