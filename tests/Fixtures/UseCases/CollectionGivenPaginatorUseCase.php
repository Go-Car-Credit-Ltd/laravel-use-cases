<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Illuminate\Pagination\LengthAwarePaginator;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;

/**
 * Declares Collection but returns a paginator, which needs Paginated.
 *
 * @extends BaseUseCase<array{}, LengthAwarePaginator<int, string>>
 */
final class CollectionGivenPaginatorUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = ItemResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Collection;

    protected function execute(array $data): LengthAwarePaginator
    {
        return new LengthAwarePaginator(['a'], 1, 15, 1);
    }
}
