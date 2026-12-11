<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ReadOnlyProbeUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\TransactionProbeUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * The transaction depth execute() runs at.
 */
#[CoversClass(BaseUseCase::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(UseCaseExecutionContext::class)]
class TransactionTest extends TestCase
{
    public function test_an_outermost_call_runs_inside_one_transaction(): void
    {
        self::assertSame(['level' => 1], (new TransactionProbeUseCase())->handle([], new Request()));
    }

    public function test_a_call_inside_a_callers_transaction_joins_it_rather_than_nesting(): void
    {
        $result = DB::transaction(static fn (): mixed => (new TransactionProbeUseCase())->handle([], new Request()));

        self::assertSame(['level' => 1], $result);
    }

    public function test_a_read_only_use_case_runs_outside_any_transaction(): void
    {
        self::assertSame(['level' => 0], (new ReadOnlyProbeUseCase())->handle([], new Request()));
    }

    public function test_a_read_only_use_case_still_joins_a_callers_transaction(): void
    {
        $result = DB::transaction(static fn (): mixed => (new ReadOnlyProbeUseCase())->handle([], new Request()));

        self::assertSame(['level' => 1], $result);
    }
}
