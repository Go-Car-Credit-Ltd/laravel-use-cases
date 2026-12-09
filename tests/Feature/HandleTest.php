<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Validation\ValidationException;
use LogicException;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\GreetUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\InternalUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoRequestUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoResourceUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * Calling a UseCase directly, as another UseCase or a job would.
 */
class HandleTest extends TestCase
{
    public function test_handle_validates_with_request_and_shapes_with_resource(): void
    {
        $this->assertSame(['greeting' => 'Hello Ann'], (new GreetUseCase())->handle(['name' => 'Ann']));
    }

    public function test_handle_rejects_data_the_request_rules_reject(): void
    {
        $this->expectException(ValidationException::class);

        (new GreetUseCase())->handle([]);
    }

    public function test_validation_stops_at_the_first_failing_rule_of_a_field(): void
    {
        try {
            (new GreetUseCase())->handle(['name' => 12, 'nickname' => 12]);
            $this->fail('the rules must reject an integer name and nickname');
        } catch (ValidationException $e) {
            // Without bail, 12 fails both "string" and "min:3".
            $this->assertCount(1, $e->errors()['name'], 'array-form rules');
            $this->assertCount(1, $e->errors()['nickname'], 'string-form rules');
        }
    }

    public function test_handle_without_a_resource_returns_the_raw_result(): void
    {
        $this->assertSame(['executed' => true], (new NoResourceUseCase())->handle(['name' => 'Ann']));
    }

    public function test_a_use_case_that_is_not_internal_must_declare_a_request(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(NoRequestUseCase::class . ' declares no REQUEST');

        (new NoRequestUseCase())->handle(['anything' => 1]);
    }

    public function test_an_internal_use_case_without_a_request_receives_the_data_unvalidated(): void
    {
        $this->assertSame(['anything' => 1], (new InternalUseCase())->handle(['anything' => 1]));
    }
}
