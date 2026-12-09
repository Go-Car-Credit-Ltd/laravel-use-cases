<?php

namespace Ylsalame\LaravelUseCases;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;

/**
 * TResult is what execute() returns. It is covariant so that any concrete UseCase satisfies
 * class-string<BaseUseCase<mixed>>, as BaseController::runUseCase() asks.
 *
 * @template-covariant TResult
 */
abstract class BaseUseCase
{
    /**
     * The FormRequest whose rules validate $data before execute() runs.
     * Required unless the UseCase is internal ($isInternalUseCase = true).
     *
     * @var class-string<FormRequest>|null
     */
    public const REQUEST = null;

    /**
     * The Resource that shapes the result. Required when the UseCase is called from an
     * endpoint through BaseController::runUseCase(). Optional for handle(): without one,
     * handle() returns the raw result.
     *
     * @var class-string<JsonResource>|null
     */
    public const RESOURCE = null;

    /**
     * When true, BaseController puts the whole result into one RESOURCE instance, even when
     * the result is a list, a countable object or a paginator. By default those become a
     * Resource collection.
     */
    public const RESOURCE_AS_SINGLE = false;

    protected bool $isInternalUseCase = false;

    /**
     * When true, the result of execute() is transformed with RESOURCE when handle() is used.
     */
    protected bool $autoResource = true;

    /**
     * When false, an OUTERMOST call runs execute() with no database transaction: no BEGIN or COMMIT,
     * and SELECTs may use the read connection. Inside a caller's transaction the UseCase joins it,
     * whatever this says. Only for UseCases that never write.
     */
    protected bool $transactional = true;

    /**
     * Execute the use case with transaction handling, validation and (when RESOURCE is set and
     * $autoResource is true) Resource transformation.
     *
     * @param  array<string, mixed>  $data
     * @return TResult|mixed
     */
    public function handle(array $data): mixed
    {
        $result = $this->handleWithoutResource($data);

        if (! $this->shouldTransformWithResource() || static::RESOURCE === null) {
            return $result;
        }

        return $this->transformWithResource(static::RESOURCE, $result);
    }

    /**
     * Execute the use case with validation and transaction handling, without any Resource
     * transformation. BaseController uses it so it can apply the Resource itself.
     *
     * @param  array<string, mixed>  $data
     * @return TResult
     */
    public function handleWithoutResource(array $data): mixed
    {
        UseCaseExecutionContext::add(static::class, $data);

        $validatedData = $this->validateWithFormRequest($data);

        if (DB::transactionLevel() > 0 || ! $this->isTransactional()) {
            return $this->execute($validatedData);
        }

        return DB::transaction(fn () => $this->execute($validatedData));
    }

    /**
     * Validate data with the rules of the REQUEST FormRequest. Keys the rules do not name are
     * dropped from the returned array.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function validateWithFormRequest(array $data): array
    {
        $formRequestClass = static::REQUEST;

        // Internal UseCases are exempt from needing a FormRequest. When one is declared anyway,
        // validate as normal. When none is declared, the caller is trusted code.
        if ($formRequestClass === null) {
            if ($this->isInternalUseCase) {
                return $data;
            }

            throw new LogicException(
                static::class . ' declares no REQUEST. Set REQUEST to its FormRequest class, or mark the UseCase internal.'
            );
        }

        Log::info('BaseUseCase - validating with FormRequest: ' . $formRequestClass);

        $formRequest = new $formRequestClass();
        $formRequest->merge($data);

        $rules = [];
        foreach ($this->rulesOf($formRequest) as $attribute => $rule) {
            $rules[$attribute] = match (true) {
                is_string($rule) => 'bail|' . $rule,
                is_array($rule) => array_merge(['bail'], $rule),
                default => $rule,
            };
        }

        $validator = Validator::make(
            $formRequest->all(),
            $rules,
            $formRequest->messages(),
            $formRequest->attributes()
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return $validated;
    }

    /**
     * rules() is a convention of FormRequest subclasses, not a method of FormRequest itself.
     *
     * @return array<string, mixed>
     */
    private function rulesOf(FormRequest $formRequest): array
    {
        if (! method_exists($formRequest, 'rules')) {
            throw new LogicException($formRequest::class . ' has no rules() method.');
        }

        $rules = $formRequest->rules();

        if (! is_array($rules)) {
            throw new LogicException($formRequest::class . '::rules() must return an array.');
        }

        /** @var array<string, mixed> $rules */
        return $rules;
    }

    public function isInternalUseCase(): bool
    {
        return $this->isInternalUseCase;
    }

    public function isTransactional(): bool
    {
        return $this->transactional;
    }

    protected function shouldTransformWithResource(): bool
    {
        return $this->autoResource;
    }

    /**
     * Apply the Resource to the result and return its array form. When the Resource's toArray()
     * returns null, the Resource itself is returned.
     *
     * @param  class-string<JsonResource>  $resourceClass
     */
    protected function transformWithResource(string $resourceClass, mixed $result): mixed
    {
        $resource = new $resourceClass($result);

        /** @var mixed $array a Resource subclass may return null from toArray() */
        $array = $resource->toArray(request());

        return $array === null ? $resource : $array;
    }

    /**
     * The actual use case logic - to be implemented by concrete classes.
     *
     * @param  array<string, mixed>  $data
     * @return TResult
     */
    abstract protected function execute(array $data);
}
