<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;

/**
 * Declares Paginated but returns a plain list.
 *
 * @extends BaseUseCase<array{}, list<string>>
 */
final class PaginatedGivenArrayUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = ItemResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Paginated;

    protected function execute(array $data): array
    {
        return ['a'];
    }
}
