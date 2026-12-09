<?php

namespace Ylsalame\LaravelUseCases\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * The default: the shaped result, unwrapped, as the JSON body.
 */
final class JsonSuccessResponseHandler implements SuccessResponseHandler
{
    public function handle(?array $data): JsonResponse
    {
        return response()->json($data);
    }
}
