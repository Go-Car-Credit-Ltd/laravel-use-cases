<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Foundation\Application;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * The package error response outside debug mode.
 */
#[CoversClass(PackageExceptionHandler::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseController::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(ResourceShaper::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(ErrorResponseBody::class)]
#[UsesClass(UseCaseRequest::class)]
class ErrorResponseTest extends TestCase
{
    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // Neither true nor false: exception detail must still stay out of the response.
        $app['config']->set('app.debug', null);
    }

    public function test_exception_detail_is_only_returned_when_debug_is_true(): void
    {
        $response = $this->getJson('/failing');

        $response->assertStatus(500);
        $response->assertJsonPath('errorData', []);
        $response->assertJsonMissingPath('debug');
        $response->assertJsonPath('message', PackageExceptionHandler::MESSAGE_UNEXPECTED);
    }

    public function test_the_request_id_header_is_echoed_back(): void
    {
        $response = $this->getJson('/failing', [PackageExceptionHandler::REQUEST_ID_HEADER => 'req-123']);

        $response->assertJsonPath('requestId', 'req-123');
    }

    public function test_a_validation_failure_carries_the_errors_and_no_message(): void
    {
        $response = $this->getJson('/greet');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('name');
        $response->assertJsonMissingPath('message');
    }
}
