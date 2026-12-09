<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use RuntimeException;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * @extends BaseUseCase<never>
 */
class FailingUseCase extends BaseUseCase
{
    public const REQUEST = EmptyRequest::class;

    public const RESOURCE = PassThroughResource::class;

    protected function execute(array $data): never
    {
        throw new RuntimeException('the use case failed');
    }
}
