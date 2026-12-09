<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Illuminate\Pagination\LengthAwarePaginator;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;

/**
 * @extends BaseUseCase<LengthAwarePaginator<int, string>>
 */
class PaginatedUseCase extends BaseUseCase
{
    public const REQUEST = EmptyRequest::class;

    public const RESOURCE = ItemResource::class;

    protected function execute(array $data): LengthAwarePaginator
    {
        return new LengthAwarePaginator(['a', 'b'], 2, 15, 1);
    }
}
