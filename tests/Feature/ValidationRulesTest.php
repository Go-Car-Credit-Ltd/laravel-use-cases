<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use ReflectionMethod;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\HookedRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\GreetUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\HookedUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ObjectRuleUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\StrictUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * The REQUEST runs through Laravel's own FormRequest steps.
 */
#[CoversClass(BaseUseCase::class)]
#[CoversClass(UseCaseRequest::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(BaseController::class)]
#[UsesClass(ResourceShaper::class)]
#[UsesClass(JsonSuccessResponseHandler::class)]
#[UsesClass(ErrorResponseBody::class)]
#[UsesClass(PackageExceptionHandler::class)]
class ValidationRulesTest extends TestCase
{
    public function test_a_rule_object_is_applied(): void
    {
        self::assertSame(['colour' => 'red'], (new ObjectRuleUseCase())->handle(['colour' => 'red'], new Request()));

        $this->expectException(ValidationException::class);
        (new ObjectRuleUseCase())->handle(['colour' => 'blue'], new Request());
    }

    public function test_prepare_for_validation_runs_first_and_sees_the_route(): void
    {
        $response = $this->postJson('/hooked/w-9', ['code' => '  ABC ']);

        $response->assertStatus(200);
        $response->assertExactJson(['code' => 'abc', 'route_widget' => 'w-9']);
    }

    public function test_after_validation_hooks_can_reject_the_input(): void
    {
        $response = $this->postJson('/hooked/w-9', ['code' => HookedRequest::TAKEN_CODE]);

        $response->assertStatus(422);
        $response->assertJsonPath('errors.code.0', 'The code is taken.');
        self::assertFalse(HookedRequest::$passed);
    }

    public function test_passed_validation_runs_after_a_pass(): void
    {
        $this->postJson('/hooked/w-9', ['code' => 'abc'])->assertStatus(200);

        self::assertTrue(HookedRequest::$passed);
    }

    public function test_every_field_stops_at_its_first_failing_rule(): void
    {
        $response = $this->postJson('/hooked/w-9', ['code' => ['not', 'a', 'string', 'and', 'too', 'long']]);

        $response->assertStatus(422);
        self::assertSame(['The code field must be a string.'], $response->json('errors.code'));
    }

    public function test_string_form_rules_also_stop_at_the_first_failure(): void
    {
        try {
            (new GreetUseCase())->handleUntrusted(['name' => 'Ann', 'nickname' => ['a']], new Request());
            self::fail('An invalid nickname was accepted.');
        } catch (ValidationException $e) {
            self::assertSame(['The nickname field must be a string.'], $e->validator->errors()->get('nickname'));
        }
    }

    public function test_the_callers_request_is_not_changed(): void
    {
        $request = Request::create('/hooked', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], (string) json_encode(['code' => 'Keep']));

        self::assertSame(['code' => 'xyz', 'route_widget' => null], (new HookedUseCase())->handle(['code' => ' XYZ'], $request));
        self::assertSame(['code' => 'Keep'], $request->json()->all());
    }

    public function test_form_request_attributes_apply_to_every_key_of_the_data(): void
    {
        self::assertSame(['name' => 'Ann'], (new StrictUseCase())->handle(['name' => 'Ann'], new Request()));

        try {
            (new StrictUseCase())->handle(['name' => 'Ann', 'widget_id' => 'w-1'], new Request());
            self::fail('An unknown key was accepted.');
        } catch (ValidationException $e) {
            self::assertSame(['widget_id'], array_keys($e->validator->errors()->messages()));
        }
    }

    public function test_authorize_cannot_be_overridden(): void
    {
        self::assertTrue((new ReflectionMethod(UseCaseRequest::class, 'authorize'))->isFinal());
    }
}
