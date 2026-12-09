<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\ItemResource;

/**
 * @extends BaseUseCase<list<string>>
 */
class ListUseCase extends BaseUseCase
{
    public const REQUEST = EmptyRequest::class;

    public const RESOURCE = ItemResource::class;

    protected function execute(array $data): array
    {
        return ['a', 'b'];
    }
}
