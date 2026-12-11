<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;

/**
 * Declares Collection but returns a string.
 *
 * @extends BaseUseCase<array{}, string>
 */
final class CollectionGivenScalarUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = ItemResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Collection;

    protected function execute(array $data): string
    {
        return 'not a list';
    }
}
