<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Support\ExecutionRecorder;

/**
 * Declares a RESOURCE but no RESOURCE_SHAPE: it must be refused before execute().
 *
 * @extends BaseUseCase<array{}, array{executed: true}>
 */
final class NoShapeUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    protected function execute(array $data): array
    {
        ExecutionRecorder::$executed = true;

        return ['executed' => true];
    }
}
