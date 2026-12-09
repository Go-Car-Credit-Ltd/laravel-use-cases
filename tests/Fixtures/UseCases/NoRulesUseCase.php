<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\NoRulesRequest;

/**
 * Declares a FormRequest that has no rules() method.
 *
 * @extends BaseUseCase<array<string, mixed>>
 */
final class NoRulesUseCase extends BaseUseCase
{
    public const string REQUEST = NoRulesRequest::class;

    protected function execute(array $data): array
    {
        return $data;
    }
}
