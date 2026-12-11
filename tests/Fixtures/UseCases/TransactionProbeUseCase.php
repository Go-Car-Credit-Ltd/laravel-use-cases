<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Illuminate\Support\Facades\DB;
use Ylsalame\LaravelUseCases\BaseUseCase;

/**
 * Internal; reports the transaction depth execute() ran at.
 *
 * @extends BaseUseCase<array{}, array{level: int}>
 */
final class TransactionProbeUseCase extends BaseUseCase
{
    protected bool $isInternalUseCase = true;

    protected function execute(array $data): array
    {
        return ['level' => DB::transactionLevel()];
    }
}
