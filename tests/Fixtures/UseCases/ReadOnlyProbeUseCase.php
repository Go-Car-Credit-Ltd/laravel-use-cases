<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Illuminate\Support\Facades\DB;
use Ylsalame\LaravelUseCases\BaseUseCase;

/**
 * Internal and read-only ($transactional = false); reports the transaction depth execute() ran at.
 *
 * @extends BaseUseCase<array{}, array{level: int}>
 */
final class ReadOnlyProbeUseCase extends BaseUseCase
{
    protected bool $isInternalUseCase = true;

    protected bool $transactional = false;

    protected function execute(array $data): array
    {
        return ['level' => DB::transactionLevel()];
    }
}
