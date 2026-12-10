<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\CollectionGivenPaginatorUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\CollectionGivenScalarUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\FailingUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\GreetUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\HookedUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\InternalUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ListUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoneShapeWithResourceUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoResourceUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoShapeUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NothingUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\PaginatedGivenArrayUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\PaginatedUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\SingleListUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ThrowingUseCase;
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

    public function withoutShape(Request $request): JsonResponse
    {
        return $this->runUseCase(NoShapeUseCase::class, $request);
    }

    public function noneShapeWithResource(Request $request): JsonResponse
    {
        return $this->runUseCase(NoneShapeWithResourceUseCase::class, $request);
    }

    public function internal(Request $request): JsonResponse
    {
        return $this->runUseCase(InternalUseCase::class, $request);
    }

    public function list(Request $request): JsonResponse
    {
        return $this->runUseCase(ListUseCase::class, $request);
    }

    public function singleList(Request $request): JsonResponse
    {
        return $this->runUseCase(SingleListUseCase::class, $request);
    }

    public function paginated(Request $request): JsonResponse
    {
        return $this->runUseCase(PaginatedUseCase::class, $request);
    }

    public function nothing(Request $request): JsonResponse
    {
        return $this->runUseCase(NothingUseCase::class, $request);
    }

    public function collectionGivenScalar(Request $request): JsonResponse
    {
        return $this->runUseCase(CollectionGivenScalarUseCase::class, $request);
    }

    public function collectionGivenPaginator(Request $request): JsonResponse
    {
        return $this->runUseCase(CollectionGivenPaginatorUseCase::class, $request);
    }

    public function paginatedGivenArray(Request $request): JsonResponse
    {
        return $this->runUseCase(PaginatedGivenArrayUseCase::class, $request);
    }

    public function failing(Request $request): JsonResponse
    {
        return $this->runUseCase(FailingUseCase::class, $request);
    }

    public function throwing(Request $request): JsonResponse
    {
        return $this->runUseCase(ThrowingUseCase::class, $request);
    }

    public function hooked(Request $request): JsonResponse
    {
        return $this->runUseCase(HookedUseCase::class, $request);
    }
}
