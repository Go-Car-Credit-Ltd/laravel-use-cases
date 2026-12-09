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
    /**
     * @param  array<array-key, mixed>|null  $data  The shaped result; null for ResourceShape::None.
     */
    public function handle(?array $data): JsonResponse;
}
