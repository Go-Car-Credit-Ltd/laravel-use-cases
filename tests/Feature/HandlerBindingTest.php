<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Exceptions\UseCaseExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Http\Responses\SuccessResponseHandler;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Handlers\EnvelopeSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Handlers\RecordingExceptionHandler;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * Response handling is swapped by binding an interface, not by config.
 */
#[CoversClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseController::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(PackageExceptionHandler::class)]
#[UsesClass(ResourceShaper::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(ErrorResponseBody::class)]
#[UsesClass(UseCaseRequest::class)]
class HandlerBindingTest extends TestCase
{
    public function test_the_package_binds_its_default_handlers(): void
    {
        self::assertInstanceOf(PackageExceptionHandler::class, app(UseCaseExceptionHandler::class));
        self::assertInstanceOf(JsonSuccessResponseHandler::class, app(SuccessResponseHandler::class));
    }

    public function test_an_application_binding_replaces_the_exception_handler(): void
    {
        app()->bind(UseCaseExceptionHandler::class, RecordingExceptionHandler::class);

        $response = $this->getJson('/failing');

        $response->assertStatus(500);
        $response->assertJsonPath('status', ErrorResponseBody::STATUS_FAILURE);
        $response->assertJsonPath('recorded', 'the use case failed');
    }

    public function test_an_application_binding_replaces_the_success_handler(): void
    {
        app()->bind(SuccessResponseHandler::class, EnvelopeSuccessResponseHandler::class);

        $response = $this->getJson('/greet?name=John');

        $response->assertStatus(200);
        $response->assertExactJson(['status' => 'success', 'data' => ['greeting' => 'Hello John']]);
    }
}
