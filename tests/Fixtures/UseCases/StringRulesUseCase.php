<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\StringRulesRequest;

/**
 * Declares a FormRequest whose rules() returns a string.
 *
 * @extends BaseUseCase<array<string, mixed>>
 */
final class StringRulesUseCase extends BaseUseCase
{
    public const string REQUEST = StringRulesRequest::class;

    protected function execute(array $data): array
    {
        return $data;
    }
}
