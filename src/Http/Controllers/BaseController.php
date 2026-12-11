<?php

namespace Ylsalame\LaravelUseCases\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\UseCaseExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\SuccessResponseHandler;

/**
 * Runs a UseCase for an endpoint: collects the input, validates it with the UseCase's REQUEST,
 * executes it, shapes the result as its RESOURCE_SHAPE declares and builds the JSON response.
 *
 * Each endpoint is a real, typed method that names its UseCase:
 *
 *     public function update(Request $request): JsonResponse
 *     {
 *         return $this->runUseCase(WidgetUpdateUseCase::class, $request);
 *     }
 */
abstract class BaseController extends Controller
{
    /**
     * @param  class-string<BaseUseCase<*, mixed>>  $useCaseClass  Any TInput: the request body is
     *                                                               untrusted, so REQUEST checks it.
     * @param  array<string, mixed>  $context  Values the controller supplies itself, such as
     *                                          $request->ip(). Merged last, so they win over body
     *                                          fields and route parameters of the same name. Like
     *                                          all input, they reach execute() only when the
     *                                          REQUEST rules name them.
     */
    protected function runUseCase(string $useCaseClass, Request $request, array $context = []): JsonResponse
    {
        $data = [];

        try {
            $data = $this->collectInput($request, $context);

            $useCase = app()->make($useCaseClass);

            if (! $useCase instanceof BaseUseCase) {
                throw new LogicException($useCaseClass . ' resolved to ' . get_debug_type($useCase) . ', not a BaseUseCase.');
            }

            if ($useCase->isInternalUseCase()) {
                throw new LogicException('This UseCase is internal-only and cannot be accessed from an endpoint.');
            }

            // Checked before execute() so a declaration mistake can't surface after a commit.
            $shape = ResourceShaper::declaredShape($useCaseClass, $useCase::RESOURCE_SHAPE, $useCase::RESOURCE);

            $result = $useCase->handleUntrusted($data, $request);

            $output = ResourceShaper::shape($useCaseClass, $shape, $useCase::RESOURCE, $result, $request);

            return app()->make(SuccessResponseHandler::class)->handle($output);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            return $this->handleUseCaseException($e, $data, $request);
        }
    }

    /**
     * Route parameters are merged after the body, so a path segment always wins over a body
     * field of the same name: POST /widgets/{id} carrying {"id": "other"} must act on the URL's
     * record, or anything keyed on the URL (logging, auditing, authorisation) is bypassable.
     * Controller context is merged last of all.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function collectInput(Request $request, array $context): array
    {
        $route = $request->route();

        /** @var array<string, mixed> $body */
        $body = $request->all();

        /** @var array<string, mixed> $routeParameters */
        $routeParameters = $route instanceof Route ? $route->parameters() : [];

        return array_merge($body, $routeParameters, $context);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleUseCaseException(Throwable $e, array $data, Request $request): JsonResponse
    {
        Log::error('BaseController - unhandled exception', [
            'exception' => $e,
        ]);

        return app()->make(UseCaseExceptionHandler::class)->handle($e, $data, $request);
    }
}
