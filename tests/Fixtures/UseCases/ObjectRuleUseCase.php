<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\ObjectRuleRequest;

/**
 * Validated by a FormRequest whose rule is a single rule object.
 *
 * @extends BaseUseCase<array{colour?: string}, array{colour?: string}>
 */
final class ObjectRuleUseCase extends BaseUseCase
{
    public const string REQUEST = ObjectRuleRequest::class;

    protected function execute(array $data): array
    {
        return $data;
    }
}
