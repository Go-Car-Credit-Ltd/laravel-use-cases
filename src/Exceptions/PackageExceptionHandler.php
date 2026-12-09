<?php

namespace Ylsalame\LaravelUseCases\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;

/**
 * Default package error handler for UseCase API errors: maps common exception types to a status
 * code and a structured JSON body. With app.debug true, the body also carries the exception
 * detail; otherwise that detail is only logged.
 */
class PackageExceptionHandler implements UseCaseExceptionHandler
{
    /** Header a caller can send to have its own id echoed back as requestId. */
    public const string REQUEST_ID_HEADER = 'X-Request-ID';

    /** The "status" value of every error response. */
    public const string STATUS_FAILURE = 'failure';

    public const string MESSAGE_UNAUTHENTICATED = 'unauthorized';

    public const string MESSAGE_RECORD_NOT_FOUND = 'Target record not found';

    public const string MESSAGE_UNEXPECTED = 'An unexpected error has happened';

    /** Returned when building the error response itself failed. */
    public const string MESSAGE_HANDLER_FAILED = 'Error code A-0034';

    /** Keys of every error response body. */
    public const string KEY_STATUS = 'status';

    public const string KEY_STATUS_CODE = 'statusCode';

    public const string KEY_MESSAGE = 'message';

    public const string KEY_DATA = 'data';

    public const string KEY_REQUEST_ID = 'requestId';

    public const string KEY_TIMESTAMP = 'timestamp';

    /** Exception detail; filled only when app.debug is true. */
    public const string KEY_ERROR_DATA = 'errorData';

    /** Validation errors, keyed by field. */
    public const string KEY_ERRORS = 'errors';

    /** Present, and true, only when app.debug is true. */
    public const string KEY_DEBUG = 'debug';

    /**
     * For an HttpResponseException, the value under this key of the UseCase input is copied
     * into the response's "errors".
     */
    private const string INPUT_ERRORS_KEY = 'errors';

    /** Replaces object values in the logged request parameters. */
    private const string OBJECT_PLACEHOLDER = '<object>';

    /** Separates the fields of the single error log line. */
    private const string LOG_FIELD_SEPARATOR = ' || ';

    private const int JSON_OPTIONS = JSON_PRETTY_PRINT;

    public function handle(Throwable $exception, array $data, Request $request): JsonResponse
    {
        try {
            $debug = config('app.debug') === true;
            $statusCode = $this->statusCodeFor($exception);
            $route = $request->route();

            $routeParameters = [];
            $requestParameters = [];
            if ($route instanceof Route) {
                $routeParameters = $route->parameters();
                $requestParameters = array_map(
                    static fn (mixed $value): mixed => is_object($value) ? self::OBJECT_PLACEHOLDER : $value,
                    $request->all()
                );
            }

            $errorData = [
                'timestamp' => microtime(true),
                'environment' => config('app.env'),
                'routeAction' => $route instanceof Route ? $route->getAction('controller') : null,
                'currentUrl' => $request->url(),
                'requestMethod' => $request->method(),
                'exceptionType' => get_class($exception),
                'msg' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'file' => $exception->getFile(),
                'methodData' => json_encode($data),
                'routeParameters' => json_encode($routeParameters),
                'requestParameters' => json_encode($requestParameters),
                'statusCode' => $statusCode,
                'trace' => $this->formatTrace($exception),
                'useCaseExecutions' => UseCaseExecutionContext::all(),
            ];

            $logFields = [];
            foreach ($errorData as $key => $value) {
                $logFields[] = $key . ': ' . $this->stringify($value);
            }
            Log::error(implode(self::LOG_FIELD_SEPARATOR, $logFields));

            $responseData = [
                self::KEY_STATUS => self::STATUS_FAILURE,
                self::KEY_STATUS_CODE => $statusCode,
                self::KEY_DATA => null,
                self::KEY_REQUEST_ID => $this->requestId($request),
                self::KEY_TIMESTAMP => microtime(true),
                self::KEY_ERROR_DATA => $debug ? $errorData : [],
            ];

            if ($debug) {
                $responseData[self::KEY_DEBUG] = true;
            }

            if ($exception instanceof HttpResponseException && isset($data[self::INPUT_ERRORS_KEY])) {
                $responseData[self::KEY_ERRORS] = $data[self::INPUT_ERRORS_KEY];
            }

            if ($exception instanceof ValidationException) {
                $responseData[self::KEY_ERRORS] = $exception->errors();
            }

            $message = $this->messageFor($exception);
            if ($message !== null) {
                $responseData[self::KEY_MESSAGE] = $message;
            }

            return response()->json($responseData, $statusCode, [], self::JSON_OPTIONS);
        } catch (\Exception $e) {
            return response()->json([
                self::KEY_STATUS => self::STATUS_FAILURE,
                self::KEY_STATUS_CODE => Response::HTTP_INTERNAL_SERVER_ERROR,
                self::KEY_MESSAGE => self::MESSAGE_HANDLER_FAILED,
                self::KEY_DATA => [],
                self::KEY_REQUEST_ID => $this->requestId($request),
                self::KEY_ERROR_DATA => [$e->getMessage()],
            ], Response::HTTP_INTERNAL_SERVER_ERROR, [], self::JSON_OPTIONS);
        }
    }

    private function statusCodeFor(Throwable $exception): int
    {
        return match (true) {
            $exception instanceof NotFoundHttpException => Response::HTTP_NOT_FOUND,
            $exception instanceof ModelNotFoundException,
            $exception instanceof HttpResponseException,
            $exception instanceof ValidationException => Response::HTTP_UNPROCESSABLE_ENTITY,
            $exception instanceof AuthenticationException => Response::HTTP_UNAUTHORIZED,
            $exception instanceof HttpException => $exception->getStatusCode(),
            default => Response::HTTP_INTERNAL_SERVER_ERROR,
        };
    }

    /**
     * The "message" of the response, or null when the response carries none (validation
     * errors and HttpResponseException carry "errors" instead).
     */
    private function messageFor(Throwable $exception): ?string
    {
        return match (true) {
            $exception instanceof HttpResponseException,
            $exception instanceof ValidationException => null,
            $exception instanceof AuthenticationException => self::MESSAGE_UNAUTHENTICATED,
            // Before HttpException: NotFoundHttpException is one.
            $exception instanceof NotFoundHttpException => $exception->getMessage(),
            $exception instanceof ModelNotFoundException => self::MESSAGE_RECORD_NOT_FOUND,
            $exception instanceof HttpException => $exception->getMessage(),
            default => self::MESSAGE_UNEXPECTED,
        };
    }

    /**
     * @return list<string>
     */
    private function formatTrace(Throwable $exception): array
    {
        $formattedTrace = [];
        foreach ($exception->getTrace() as $index => $frame) {
            $formattedTrace[] = sprintf(
                '#%d %s ) @LINE %s: %s%s()',
                $index,
                $frame['file'] ?? 'unknown file',
                $frame['line'] ?? 'unknown line',
                isset($frame['class']) ? $frame['class'] . '->' : '',
                $frame['function'],
            );
        }

        return $formattedTrace;
    }

    private function requestId(Request $request): string
    {
        $header = $request->header(self::REQUEST_ID_HEADER);

        return is_string($header) ? $header : uniqid();
    }

    private function stringify(mixed $value): string
    {
        if (is_array($value)) {
            return (string) json_encode($value);
        }

        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return get_debug_type($value);
    }
}
