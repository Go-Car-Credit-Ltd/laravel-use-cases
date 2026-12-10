<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Foundation\Application;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use stdClass;
use Symfony\Component\HttpFoundation\Response;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Support\ExecutionRecorder;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\GreetUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ThrowingUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * What an endpoint does with each UseCase declaration and each declared RESOURCE_SHAPE.
 */
#[CoversClass(BaseController::class)]
#[CoversClass(ResourceShaper::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(JsonSuccessResponseHandler::class)]
#[UsesClass(PackageExceptionHandler::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(ErrorResponseBody::class)]
#[UsesClass(UseCaseRequest::class)]
class EndpointWiringTest extends TestCase
{
    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // With debug on, the package handler puts the exception message in errorData.msg.
        $app['config']->set('app.debug', true);
    }

    public function test_a_shape_that_needs_a_resource_without_one_is_refused_before_it_executes(): void
    {
        $this->assertRefusedBeforeExecuting($this->getJson('/without-resource?name=John'), 'declares RESOURCE_SHAPE Single but no RESOURCE');
    }

    public function test_a_use_case_without_a_shape_is_refused_before_it_executes(): void
    {
        $this->assertRefusedBeforeExecuting($this->getJson('/without-shape'), 'declares no RESOURCE_SHAPE');
    }

    public function test_shape_none_with_a_resource_is_refused_before_it_executes(): void
    {
        $this->assertRefusedBeforeExecuting($this->getJson('/none-shape-with-resource'), 'must not declare a RESOURCE');
    }

    public function test_an_internal_use_case_cannot_be_reached_from_an_endpoint(): void
    {
        $this->assertFailedWith($this->getJson('/internal'), 'internal-only');
    }

    public function test_shape_collection_gives_one_resource_per_entry(): void
    {
        $response = $this->getJson('/list');

        $response->assertStatus(200);
        $response->assertExactJson([['item' => 'a'], ['item' => 'b']]);
    }

    public function test_shape_single_puts_the_whole_result_in_one_resource_even_when_it_is_a_list(): void
    {
        $response = $this->getJson('/single-list');

        $response->assertStatus(200);
        $response->assertExactJson(['item' => ['a', 'b']]);
    }

    public function test_shape_paginated_keeps_the_page_data_and_shapes_each_item(): void
    {
        $response = $this->getJson('/paginated');

        $response->assertStatus(200);
        $response->assertJsonPath('data', [['item' => 'a'], ['item' => 'b']]);
        $response->assertJsonPath('total', 2);
        $response->assertJsonPath('current_page', 1);
    }

    public function test_shape_none_answers_with_an_empty_json_object(): void
    {
        $response = $this->getJson('/nothing');

        $response->assertStatus(200);
        self::assertSame('{}', $response->baseResponse->getContent());
    }

    public function test_shape_collection_refuses_a_result_that_is_not_iterable(): void
    {
        $this->assertFailedWith($this->getJson('/collection-given-scalar'), 'declares RESOURCE_SHAPE Collection but returned string');
    }

    public function test_shape_collection_refuses_a_paginator(): void
    {
        $this->assertFailedWith($this->getJson('/collection-given-paginator'), 'returned a paginator; declare Paginated');
    }

    public function test_shape_paginated_refuses_a_result_that_is_not_a_paginator(): void
    {
        $this->assertFailedWith($this->getJson('/paginated-given-array'), 'declares RESOURCE_SHAPE Paginated but returned array');
    }

    public function test_an_exception_in_the_use_case_returns_the_package_error_response(): void
    {
        $response = $this->getJson('/failing');

        $response->assertStatus(500);
        $response->assertJsonPath('status', ErrorResponseBody::STATUS_FAILURE);
        $response->assertJsonPath('message', PackageExceptionHandler::MESSAGE_UNEXPECTED);
        $response->assertJsonPath('errorData.msg', 'the use case failed');
    }

    public function test_an_http_response_exception_passes_through_untouched(): void
    {
        ThrowingUseCase::$toThrow = new HttpResponseException(new JsonResponse(['custom' => true], Response::HTTP_I_AM_A_TEAPOT));

        $response = $this->getJson('/throwing');

        $response->assertStatus(Response::HTTP_I_AM_A_TEAPOT);
        $response->assertExactJson(['custom' => true]);
    }

    public function test_a_binding_that_resolves_to_something_else_is_refused(): void
    {
        app()->bind(GreetUseCase::class, static fn (): stdClass => new stdClass());

        $response = $this->getJson('/greet?name=John');

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $response->assertJsonPath('errorData.msg', GreetUseCase::class . ' resolved to stdClass, not a BaseUseCase.');
    }

    /**
     * @param  TestResponse<\Symfony\Component\HttpFoundation\Response>  $response
     */
    private function assertRefusedBeforeExecuting(TestResponse $response, string $reason): void
    {
        $this->assertFailedWith($response, $reason);
        self::assertFalse(ExecutionRecorder::$executed, 'execute() must not run when the declarations are wrong');
    }

    /**
     * @param  TestResponse<\Symfony\Component\HttpFoundation\Response>  $response
     */
    private function assertFailedWith(TestResponse $response, string $reason): void
    {
        $response->assertStatus(500);
        $message = $response->json('errorData.msg');
        self::assertIsString($message);
        self::assertStringContainsString($reason, $message);
    }
}
