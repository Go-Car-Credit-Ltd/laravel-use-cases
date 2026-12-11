<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\RequestPathResource;

/**
 * Internal, shaped by a Resource that reports the request's path.
 *
 * @extends BaseUseCase<array{}, null>
 */
final class RequestPathUseCase extends BaseUseCase
{
    public const string RESOURCE = RequestPathResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected bool $isInternalUseCase = true;

    protected function execute(array $data): null
    {
        return null;
    }
}
