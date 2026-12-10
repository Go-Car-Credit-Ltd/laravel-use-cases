<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Support\ExecutionRecorder;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\GreetUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\InternalUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ListUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoRequestUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoResourceUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoShapeUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NothingUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\PaginatedUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\RequestPathUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * Calling a UseCase directly, as another UseCase or a job would.
 */
#[CoversClass(BaseUseCase::class)]
#[CoversClass(ResourceShaper::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(UseCaseRequest::class)]
class HandleTest extends TestCase
{
    public function test_handle_validates_with_request_and_shapes_with_resource(): void
    {
        self::assertSame(['greeting' => 'Hello Ann'], (new GreetUseCase())->handle(['name' => 'Ann'], new Request()));
    }

    public function test_handle_shapes_with_the_request_it_is_given(): void
    {
        $result = (new RequestPathUseCase())->handle([], Request::create('/from-the-caller'));

        self::assertSame(['path' => 'from-the-caller'], $result);
    }

    public function test_handle_shapes_a_collection_exactly_as_an_endpoint_does(): void
    {
        self::assertSame([['item' => 'a'], ['item' => 'b']], (new ListUseCase())->handle([], new Request()));
    }

    public function test_handle_shapes_a_paginator_exactly_as_an_endpoint_does(): void
    {
        $page = (new PaginatedUseCase())->handle([], new Request());

        self::assertIsArray($page);
        self::assertSame([['item' => 'a'], ['item' => 'b']], $page['data']);
        self::assertSame(2, $page['total']);
    }

    public function test_handle_returns_the_raw_result_for_shape_none(): void
    {
        self::assertNull((new NothingUseCase())->handle([], new Request()));
    }

    public function test_handle_refuses_a_resource_without_a_shape_before_it_executes(): void
    {
        try {
            (new NoShapeUseCase())->handle([], new Request());
            self::fail('a RESOURCE without a RESOURCE_SHAPE must be refused');
        } catch (LogicException $e) {
            self::assertStringContainsString('declares no RESOURCE_SHAPE', $e->getMessage());
        }

        self::assertFalse(ExecutionRecorder::$executed, 'execute() must not run when the declarations are wrong');
    }

    public function test_handle_rejects_data_the_request_rules_reject(): void
    {
        $this->expectException(ValidationException::class);

        (new GreetUseCase())->handle([], new Request());
    }

    public function test_validation_stops_at_the_first_failing_rule_of_a_field(): void
    {
        try {
            (new GreetUseCase())->handle(['name' => 12, 'nickname' => 12], new Request());
            self::fail('the rules must reject an integer name and nickname');
        } catch (ValidationException $e) {
            // Without bail, 12 fails both "string" and "min:3".
            self::assertCount(1, $e->validator->errors()->get('name'), 'array-form rules');
            self::assertCount(1, $e->validator->errors()->get('nickname'), 'string-form rules');
        }
    }

    public function test_handle_without_a_resource_returns_the_raw_result(): void
    {
        self::assertSame(['executed' => true], (new NoResourceUseCase())->handle(['name' => 'Ann'], new Request()));
    }

    public function test_a_use_case_that_is_not_internal_must_declare_a_request(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(NoRequestUseCase::class . ' declares no REQUEST');

        (new NoRequestUseCase())->handle(['anything' => 1], new Request());
    }

    public function test_a_use_case_reports_whether_it_is_internal(): void
    {
        self::assertTrue((new InternalUseCase())->isInternalUseCase());
        self::assertFalse((new GreetUseCase())->isInternalUseCase());
    }

    public function test_an_internal_use_case_without_a_request_receives_the_data_unvalidated(): void
    {
        self::assertSame(['anything' => 1], (new InternalUseCase())->handle(['anything' => 1], new Request()));
    }
}
