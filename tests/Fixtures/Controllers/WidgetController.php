<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\FailingUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\GreetUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\InternalUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ListAsSingleUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ListUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoResourceUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\PaginatedUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\WidgetUpdateUseCase;

/**
 * Deliberately outside App\Http\Controllers, and its method names have nothing to do with the
 * UseCase names: wiring is by ::class, not by location or naming.
 */
final class WidgetController extends BaseController
{
    public function greet(Request $request): JsonResponse
    {
        return $this->runUseCase(GreetUseCase::class, $request);
    }

    public function update(Request $request): JsonResponse
    {
        return $this->runUseCase(WidgetUpdateUseCase::class, $request);
    }

    public function updateWithClientIp(Request $request): JsonResponse
    {
        return $this->runUseCase(WidgetUpdateUseCase::class, $request, ['client_ip' => $request->ip()]);
    }

    public function withoutResource(Request $request): JsonResponse
    {
        return $this->runUseCase(NoResourceUseCase::class, $request);
    }

    public function internal(Request $request): JsonResponse
    {
        return $this->runUseCase(InternalUseCase::class, $request);
    }

    public function list(Request $request): JsonResponse
    {
        return $this->runUseCase(ListUseCase::class, $request);
    }

    public function listAsSingle(Request $request): JsonResponse
    {
        return $this->runUseCase(ListAsSingleUseCase::class, $request);
    }

    public function paginated(Request $request): JsonResponse
    {
        return $this->runUseCase(PaginatedUseCase::class, $request);
    }

    public function failing(Request $request): JsonResponse
    {
        return $this->runUseCase(FailingUseCase::class, $request);
    }
}
