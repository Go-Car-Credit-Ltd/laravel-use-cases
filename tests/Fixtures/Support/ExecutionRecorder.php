<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Support;

/**
 * Lets a test prove whether a fixture UseCase's execute() ran.
 */
final class ExecutionRecorder
{
    public static bool $executed = false;
}
