<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Exceptions\UseCaseExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Http\Responses\SuccessResponseHandler;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Handlers\EnvelopeSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Handlers\RecordingExceptionHandler;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * Response handling is swapped by binding an interface, not by config.
 */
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
        $response->assertJsonPath('status', PackageExceptionHandler::STATUS_FAILURE);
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
