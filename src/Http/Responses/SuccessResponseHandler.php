<?php

namespace Ylsalame\LaravelUseCases\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Builds the JSON response for a successful UseCase endpoint.
 *
 * The package binds JsonSuccessResponseHandler. To wrap responses differently, bind your own
 * implementation in a service provider.
 */
interface SuccessResponseHandler
{
    public function handle(mixed $data): JsonResponse;
}
