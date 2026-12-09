<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * Internal, with no REQUEST: trusted callers' data goes straight to execute().
 *
 * @extends BaseUseCase<array<string, mixed>>
 */
class InternalUseCase extends BaseUseCase
{
    public const RESOURCE = PassThroughResource::class;

    protected bool $isInternalUseCase = true;

    protected function execute(array $data): array
    {
        return $data;
    }
}
