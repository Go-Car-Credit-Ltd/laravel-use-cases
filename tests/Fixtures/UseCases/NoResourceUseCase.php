<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\NameRequest;

/**
 * Declares a REQUEST but no RESOURCE. Records whether execute() ran, so a test can prove an
 * endpoint refuses it before any work is done.
 *
 * @extends BaseUseCase<array{executed: true}>
 */
class NoResourceUseCase extends BaseUseCase
{
    public const REQUEST = NameRequest::class;

    public static bool $executed = false;

    protected function execute(array $data): array
    {
        self::$executed = true;

        return ['executed' => true];
    }
}
