<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;

/**
 * Returns a list, but declares RESOURCE_AS_SINGLE, so the whole list goes into one Resource.
 *
 * @extends BaseUseCase<list<string>>
 */
class ListAsSingleUseCase extends BaseUseCase
{
    public const REQUEST = EmptyRequest::class;

    public const RESOURCE = ItemResource::class;

    public const RESOURCE_AS_SINGLE = true;

    protected function execute(array $data): array
    {
        return ['a', 'b'];
    }
}
