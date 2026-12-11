<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ThrowingUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * Each exception type the package handler maps, sent through a real endpoint.
 */
#[CoversClass(PackageExceptionHandler::class)]
#[CoversClass(ErrorResponseBody::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseController::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(ResourceShaper::class)]
#[UsesClass(UseCaseExecutionContext::class)]
#[UsesClass(UseCaseRequest::class)]
class ExceptionMappingTest extends TestCase
{
    /**
     * @return iterable<string, array{Throwable, int, string}>
     */
    public static function mappedExceptions(): iterable
    {
        yield 'unauthenticated' => [new AuthenticationException(), Response::HTTP_UNAUTHORIZED, PackageExceptionHandler::MESSAGE_UNAUTHENTICATED];
        yield 'forbidden' => [new AuthorizationException(), Response::HTTP_FORBIDDEN, 'This action is unauthorized.'];
        yield 'forbidden, shown as not found' => [(new AuthorizationException('no such widget'))->withStatus(Response::HTTP_NOT_FOUND), Response::HTTP_NOT_FOUND, 'no such widget'];
        yield 'route not found' => [new NotFoundHttpException('no such page'), Response::HTTP_NOT_FOUND, 'no such page'];
        yield 'model not found' => [new ModelNotFoundException(), Response::HTTP_UNPROCESSABLE_ENTITY, PackageExceptionHandler::MESSAGE_RECORD_NOT_FOUND];
        yield 'other http exception' => [new HttpException(Response::HTTP_CONFLICT, 'already taken'), Response::HTTP_CONFLICT, 'already taken'];
        yield 'anything else' => [new RuntimeException('boom'), Response::HTTP_INTERNAL_SERVER_ERROR, PackageExceptionHandler::MESSAGE_UNEXPECTED];
    }

    #[DataProvider('mappedExceptions')]
    public function test_each_exception_type_gets_its_status_and_message(Throwable $exception, int $status, string $message): void
    {
        ThrowingUseCase::$toThrow = $exception;

        $response = $this->getJson('/throwing');

        $response->assertStatus($status);
        $response->assertJsonPath(ErrorResponseBody::KEY_STATUS_CODE, $status);
        $response->assertJsonPath(ErrorResponseBody::KEY_MESSAGE, $message);
    }

    public function test_objects_in_the_request_are_replaced_in_the_error_report(): void
    {
        config()->set('app.debug', true);
        ThrowingUseCase::$toThrow = new RuntimeException('boom');

        $response = $this->call('GET', '/throwing', ['name' => 'Ann'], [], ['upload' => UploadedFile::fake()->create('a.txt')]);

        $response->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        $requestParameters = $response->json('errorData.requestParameters');
        self::assertIsString($requestParameters);
        self::assertSame(['name' => 'Ann', 'upload' => '<object>'], json_decode($requestParameters, true));
    }

    public function test_a_failure_while_building_the_error_response_returns_the_package_error_code(): void
    {
        Log::shouldReceive('error')->andThrow(new RuntimeException('log channel down'));

        $response = (new PackageExceptionHandler())->handle(new RuntimeException('original'), [], new Request());

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        self::assertSame([
            ErrorResponseBody::KEY_STATUS => ErrorResponseBody::STATUS_FAILURE,
            ErrorResponseBody::KEY_STATUS_CODE => Response::HTTP_INTERNAL_SERVER_ERROR,
            ErrorResponseBody::KEY_MESSAGE => PackageExceptionHandler::MESSAGE_HANDLER_FAILED,
            ErrorResponseBody::KEY_DATA => null,
            ErrorResponseBody::KEY_ERROR_DATA => [],
        ], $this->withoutGeneratedValues($response));
    }

    public function test_with_debug_the_package_error_code_carries_the_failure(): void
    {
        config()->set('app.debug', true);
        Log::shouldReceive('error')->andThrow(new RuntimeException('log channel down'));

        $response = (new PackageExceptionHandler())->handle(new RuntimeException('original'), [], new Request());

        self::assertSame([
            ErrorResponseBody::KEY_STATUS => ErrorResponseBody::STATUS_FAILURE,
            ErrorResponseBody::KEY_STATUS_CODE => Response::HTTP_INTERNAL_SERVER_ERROR,
            ErrorResponseBody::KEY_MESSAGE => PackageExceptionHandler::MESSAGE_HANDLER_FAILED,
            ErrorResponseBody::KEY_DATA => null,
            ErrorResponseBody::KEY_ERROR_DATA => ['log channel down'],
            ErrorResponseBody::KEY_DEBUG => true,
        ], $this->withoutGeneratedValues($response));
    }

    public function test_a_validation_failure_carries_errors_and_no_message(): void
    {
        $response = $this->getJson('/greet');

        $body = $response->json();
        self::assertIsArray($body);
        self::assertArrayNotHasKey(ErrorResponseBody::KEY_MESSAGE, $body);
        self::assertSame(['name' => ['The name field is required.']], $body[ErrorResponseBody::KEY_ERRORS]);
    }

    /**
     * The body, after checking that requestId and timestamp are there, without them.
     *
     * @return array<array-key, mixed>
     */
    private function withoutGeneratedValues(JsonResponse $response): array
    {
        $body = $response->getData(true);
        self::assertIsArray($body);
        self::assertIsString($body[ErrorResponseBody::KEY_REQUEST_ID]);
        self::assertIsFloat($body[ErrorResponseBody::KEY_TIMESTAMP]);
        unset($body[ErrorResponseBody::KEY_REQUEST_ID], $body[ErrorResponseBody::KEY_TIMESTAMP]);

        return $body;
    }
}
