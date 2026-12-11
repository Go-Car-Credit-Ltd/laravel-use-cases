<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\StrictRequest;

/**
 * @extends BaseUseCase<array{name: string}, array{name: string}>
 */
final class StrictUseCase extends BaseUseCase
{
    public const string REQUEST = StrictRequest::class;

    protected function execute(array $data): array
    {
        return $data;
    }
}
