<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Handlers;

use Illuminate\Http\JsonResponse;
use Ylsalame\LaravelUseCases\Http\Responses\SuccessResponseHandler;

final class EnvelopeSuccessResponseHandler implements SuccessResponseHandler
{
    public function handle(?array $data): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => $data]);
    }
}
