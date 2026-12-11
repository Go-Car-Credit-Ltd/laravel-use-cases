<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\NameRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Support\ExecutionRecorder;

/**
 * Declares RESOURCE_SHAPE Single but no RESOURCE: an endpoint must refuse it before execute().
 *
 * @extends BaseUseCase<array{name: string, nickname?: string|null}, array{executed: true}>
 */
final class NoResourceUseCase extends BaseUseCase
{
    public const string REQUEST = NameRequest::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected function execute(array $data): array
    {
        ExecutionRecorder::$executed = true;

        return ['executed' => true];
    }
}
