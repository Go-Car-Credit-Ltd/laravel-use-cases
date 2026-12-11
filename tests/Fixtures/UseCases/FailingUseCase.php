<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use RuntimeException;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * @extends BaseUseCase<array{}, never>
 */
final class FailingUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected function execute(array $data): never
    {
        throw new RuntimeException('the use case failed');
    }
}
