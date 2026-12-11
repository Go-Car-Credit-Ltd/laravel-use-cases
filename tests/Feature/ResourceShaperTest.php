<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ListUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * Edge results for each shape.
 */
#[CoversClass(ResourceShaper::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(UseCaseExecutionContext::class)]
class ResourceShaperTest extends TestCase
{
    public function test_an_empty_collection_shapes_to_an_empty_list(): void
    {
        self::assertSame([], ResourceShaper::shape(ListUseCase::class, ResourceShape::Collection, ItemResource::class, [], new Request()));
    }

    public function test_a_null_single_result_still_goes_through_the_resource(): void
    {
        self::assertSame(['item' => null], ResourceShaper::shape(ListUseCase::class, ResourceShape::Single, ItemResource::class, null, new Request()));
    }

    public function test_an_empty_page_keeps_its_page_data(): void
    {
        $page = ResourceShaper::shape(ListUseCase::class, ResourceShape::Paginated, ItemResource::class, new LengthAwarePaginator([], 0, 15, 1), new Request());

        self::assertIsArray($page);
        self::assertSame([], $page['data']);
        self::assertSame(0, $page['total']);
    }
}
