<?php

namespace Ylsalame\LaravelUseCases\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Exceptions\UseCaseExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Responses\SuccessResponseHandler;

/**
 * Runs a UseCase for an endpoint: collects the input, validates it with the UseCase's REQUEST,
 * executes it, shapes the result with its RESOURCE and builds the JSON response.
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
     * @param  class-string<BaseUseCase<mixed>>  $useCaseClass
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

            if ($useCase->isInternalUseCase()) {
                throw new LogicException('This UseCase is internal-only and cannot be accessed from an endpoint.');
            }

            // Checked before execute() so a missing Resource can't fail after the UseCase has committed.
            $resourceClass = $useCase::RESOURCE;
            if ($resourceClass === null) {
                throw new LogicException($useCaseClass . ' declares no RESOURCE, so it cannot answer an endpoint.');
            }

            $result = $useCase->handleWithoutResource($data);

            $output = $this->shapeWithResource($resourceClass, $useCase::RESOURCE_AS_SINGLE, $result, $request);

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
     * @param  class-string<JsonResource>  $resourceClass
     */
    private function shapeWithResource(string $resourceClass, bool $asSingle, mixed $result, Request $request): mixed
    {
        if (! $asSingle && $result instanceof LengthAwarePaginator) {
            $page = $result->toArray();

            $items = [];
            foreach ($result->items() as $item) {
                $items[] = (new $resourceClass($item))->toArray($request);
            }
            $page['data'] = $items;

            return $page;
        }

        if (! $asSingle && $this->isCollection($result)) {
            return $resourceClass::collection($result);
        }

        $resource = new $resourceClass($result);

        /** @var mixed $array a Resource subclass may return null from toArray() */
        $array = $resource->toArray($request);

        return $array === null ? null : $resource;
    }

    private function isCollection(mixed $result): bool
    {
        if (is_array($result)) {
            return $result === [] || isset($result[0]);
        }

        return is_object($result) && method_exists($result, 'count');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleUseCaseException(Throwable $e, array $data, Request $request): JsonResponse
    {
        // Same message as before explicit wiring, so log searches and alerts keep matching.
        Log::error('ExtendableController - unhandled exception', [
            'exception' => $e,
        ]);

        return app()->make(UseCaseExceptionHandler::class)->handle($e, $data, $request);
    }
}
