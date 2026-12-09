<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\NoRulesRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\StringRulesRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoRulesUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ObjectRuleUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\StringRulesUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * What the REQUEST's rules() may and may not be.
 */
class ValidationRulesTest extends TestCase
{
    public function test_a_rule_object_is_applied(): void
    {
        self::assertSame(['colour' => 'red'], (new ObjectRuleUseCase())->handle(['colour' => 'red'], new Request()));

        $this->expectException(ValidationException::class);
        (new ObjectRuleUseCase())->handle(['colour' => 'blue'], new Request());
    }

    public function test_a_request_without_rules_is_refused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(NoRulesRequest::class . ' has no rules() method.');

        (new NoRulesUseCase())->handle([], new Request());
    }

    public function test_rules_that_are_not_an_array_are_refused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(StringRulesRequest::class . '::rules() must return an array.');

        (new StringRulesUseCase())->handle([], new Request());
    }
}
