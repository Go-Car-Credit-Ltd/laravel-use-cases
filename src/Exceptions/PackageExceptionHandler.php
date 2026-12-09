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
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;

/**
 * Default package error handler for UseCase API errors.
 * Based on ApiException pattern - handles common exception types and returns structured JSON.
 */
class PackageExceptionHandler implements UseCaseExceptionHandler
{
    public function handle(Throwable $exception, array $data, Request $request): JsonResponse
    {
        try {
            $requestId = $this->requestId($request);
            $exceptionCode = $this->getExceptionCode($exception);

            $route = $request->route();
            $routeParameters = [];
            $requestParameters = [];
            if ($route instanceof Route) {
                $routeParameters = $route->parameters();
                $requestParameters = $request->all();
            }

            foreach ($requestParameters as &$requestParameterValue) {
                if (is_object($requestParameterValue)) {
                    $requestParameterValue = '<object>';
                }
            }
            unset($requestParameterValue);

            $formattedTrace = [];
            foreach ($exception->getTrace() as $key => $stackPoint) {
                $trace = "#$key ";
                $trace .= ($stackPoint['file'] ?? 'unknown file');
                $trace .= ' ) @LINE ' . ($stackPoint['line'] ?? 'unknown line') . ': ';
                $trace .= (isset($stackPoint['class']) ? $stackPoint['class'] . '->' : '');
                $trace .= $stackPoint['function'] . '()';
                $formattedTrace[] = $trace;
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
                'statusCode' => $exceptionCode,
                'trace' => $formattedTrace,
                'useCaseExecutions' => UseCaseExecutionContext::all(),
            ];

            $errorDataString = '';
            foreach ($errorData as $key => $value) {
                if ($errorDataString !== '') {
                    $errorDataString .= ' || ';
                }
                $errorDataString .= $key . ': ' . $this->stringify($value);
            }
            Log::error($errorDataString);

            if (config('app.debug', false) === false) {
                $errorData = [];
            }

            $responseData = $this->buildResponseData('failure', $exceptionCode, $requestId, $errorData);

            if ($exception instanceof HttpResponseException) {
                if (isset($data['errors'])) {
                    $responseData['errors'] = $data['errors'];
                }
                return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
            }

            if ($exception instanceof ValidationException) {
                $responseData['errors'] = $exception->errors();
                return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
            }

            if ($exception instanceof AuthenticationException) {
                $responseData['message'] = 'unauthorized';
                return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
            }

            if ($exception instanceof NotFoundHttpException) {
                $responseData['message'] = $exception->getMessage();
                return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
            }

            if ($exception instanceof ModelNotFoundException) {
                $responseData['message'] = 'Target record not found';
                return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
            }

            if ($exception instanceof HttpException) {
                $responseData['message'] = $exception->getMessage();
                return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
            }

            $responseData['message'] = 'An unexpected error has happened';
            return response()->json($responseData, $exceptionCode, [], JSON_PRETTY_PRINT);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failure',
                'statusCode' => 500,
                'message' => 'Error code A-0034',
                'data' => [],
                'requestId' => $this->requestId($request),
                'errorData' => [$e->getMessage()],
            ], 500, [], JSON_PRETTY_PRINT);
        }
    }

    private function requestId(Request $request): string
    {
        $header = $request->header('X-Request-ID');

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

    private function getExceptionCode(Throwable $exception): int
    {
        if ($exception instanceof NotFoundHttpException) {
            return 404;
        }
        if ($exception instanceof ModelNotFoundException
            || $exception instanceof HttpResponseException
            || $exception instanceof ValidationException) {
            return 422;
        }
        if ($exception instanceof AuthenticationException) {
            return 401;
        }
        if ($exception instanceof HttpException) {
            return $exception->getStatusCode();
        }

        return 500;
    }

    /**
     * @param  array<string, mixed>  $errorData
     * @return array<string, mixed>
     */
    private function buildResponseData(string $status, int $statusCode, string $requestId, array $errorData): array
    {
        $data = [
            'status' => $status,
            'statusCode' => $statusCode,
            'data' => null,
            'requestId' => $requestId,
            'timestamp' => microtime(true),
            'errorData' => $errorData,
        ];

        if (config('app.debug') === true) {
            $data['debug'] = true;
        }

        return $data;
    }
}
