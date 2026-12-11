<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * Internal, with no REQUEST: trusted callers' data goes straight to execute().
 *
 * @extends BaseUseCase<array<string, mixed>, array<string, mixed>>
 */
final class InternalUseCase extends BaseUseCase
{
    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected bool $isInternalUseCase = true;

    protected function execute(array $data): array
    {
        return $data;
    }
}
