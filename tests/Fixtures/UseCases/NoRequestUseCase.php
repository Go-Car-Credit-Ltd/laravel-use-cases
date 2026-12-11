<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;

/**
 * Not internal, yet declares no REQUEST: running it must fail rather than skip validation.
 *
 * @extends BaseUseCase<array<string, mixed>, array<string, mixed>>
 */
final class NoRequestUseCase extends BaseUseCase
{
    protected function execute(array $data): array
    {
        return $data;
    }
}
