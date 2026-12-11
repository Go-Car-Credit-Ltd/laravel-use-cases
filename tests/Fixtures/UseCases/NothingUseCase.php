<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;

/**
 * Declares RESOURCE_SHAPE None: the endpoint answers with an empty JSON object.
 *
 * @extends BaseUseCase<array{}, null>
 */
final class NothingUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::None;

    protected function execute(array $data): null
    {
        return null;
    }
}
