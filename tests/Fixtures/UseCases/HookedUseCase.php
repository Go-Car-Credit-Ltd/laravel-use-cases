<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\HookedRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * Returns what HookedRequest validated.
 *
 * @extends BaseUseCase<array<string, mixed>>
 */
final class HookedUseCase extends BaseUseCase
{
    public const string REQUEST = HookedRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected function execute(array $data): array
    {
        return $data;
    }
}
