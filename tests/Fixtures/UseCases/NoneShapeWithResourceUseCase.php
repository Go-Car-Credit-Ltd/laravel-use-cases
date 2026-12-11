<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Support\ExecutionRecorder;

/**
 * Declares RESOURCE_SHAPE None together with a RESOURCE: contradictory, so it must be refused before execute().
 *
 * @extends BaseUseCase<array{}, array{executed: true}>
 */
final class NoneShapeWithResourceUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::None;

    protected function execute(array $data): array
    {
        ExecutionRecorder::$executed = true;

        return ['executed' => true];
    }
}
