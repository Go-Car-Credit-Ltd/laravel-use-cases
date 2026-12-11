<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Controllers\WidgetController;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * The end-to-end pipeline: route → controller method → REQUEST → UseCase → RESOURCE → response,
 * wired only by the ::class names the controller and the UseCase declare.
 */
#[CoversClass(BaseController::class)]
#[CoversClass(JsonSuccessResponseHandler::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(PackageExceptionHandler::class)]
#[UsesClass(ResourceShaper::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(ErrorResponseBody::class)]
#[UsesClass(UseCaseRequest::class)]
class UseCasePipelineTest extends TestCase
{
    public function test_use_case_pipeline_executes_and_transforms_response(): void
    {
        $response = $this->getJson('/greet?name=John');

        $response->assertStatus(200);
        $response->assertExactJson(['greeting' => 'Hello John']);
    }

    public function test_a_controller_method_called_without_routing_uses_the_request_body_alone(): void
    {
        $response = (new WidgetController())->greet(Request::create('/greet', 'GET', ['name' => 'Ann']));

        self::assertSame(['greeting' => 'Hello Ann'], $response->getData(true));
    }

    public function test_the_form_request_rules_are_enforced(): void
    {
        $response = $this->getJson('/greet');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('name');
    }

    public function test_input_the_rules_do_not_name_never_reaches_the_use_case(): void
    {
        $response = $this->postJson('/widgets/w-1', ['smuggled' => 'x']);

        $response->assertStatus(200);
        $response->assertExactJson(['acted_on' => 'w-1', 'client_ip' => null]);
    }
}
