<?php

namespace Ylsalame\LaravelUseCases\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Turns an exception from a UseCase endpoint into the JSON response.
 *
 * The package binds PackageExceptionHandler. To replace it, bind your own implementation in a
 * service provider. To adjust its response instead, inject PackageExceptionHandler into your
 * implementation and change what it returns.
 */
interface UseCaseExceptionHandler
{
    /**
     * @param  array<string, mixed>  $data  The input collected for the UseCase: body, route parameters and controller context.
     */
    public function handle(Throwable $exception, array $data, Request $request): JsonResponse;
}
