<?php

namespace Ylsalame\LaravelUseCases;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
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
    public const ?string REQUEST = null;

    /**
     * The Resource that shapes the result. Required by every RESOURCE_SHAPE except None.
     * Without one, handle() returns the raw result.
     *
     * @var class-string<JsonResource>|null
     */
    public const ?string RESOURCE = null;

    /**
     * How the result becomes output. Required for an endpoint, and for handle() when RESOURCE
     * is declared.
     */
    public const ?ResourceShape RESOURCE_SHAPE = null;

    /**
     * Laravel's rule that stops validating an attribute at its first failing rule. Every rule
     * set from REQUEST gets it, so each field reports one error.
     */
    private const string STOP_ON_FIRST_FAILURE_RULE = 'bail';

    /** Laravel's separator between rules in a string-form rule set. */
    private const string RULE_SEPARATOR = '|';

    /** DB::transactionLevel() when no transaction is open. */
    private const int NO_OPEN_TRANSACTION = 0;

    protected bool $isInternalUseCase = false;

    /**
     * When true, handle() shapes the result with RESOURCE and RESOURCE_SHAPE.
     */
    protected bool $autoResource = true;

    /**
     * When false, an OUTERMOST call runs execute() with no database transaction: no BEGIN or COMMIT,
     * and SELECTs may use the read connection. Inside a caller's transaction the UseCase joins it,
     * whatever this says. Only for UseCases that never write.
     */
    protected bool $transactional = true;

    /**
     * Execute the use case with transaction handling, validation and, when RESOURCE is declared
     * and $autoResource is true, shaping by RESOURCE_SHAPE.
     *
     * @param  array<string, mixed>  $data
     * @param  Request  $request  Handed to the RESOURCE when shaping. Outside an HTTP request,
     *                            such as in a queued job, pass one built for the purpose.
     * @return TResult|array<array-key, mixed>|null
     */
    public function handle(array $data, Request $request): mixed
    {
        if (! $this->shouldTransformWithResource() || static::RESOURCE === null) {
            return $this->handleWithoutResource($data);
        }

        // Checked before execute() so a declaration mistake can't surface after a commit.
        ResourceShaper::declaredShape(static::class, static::RESOURCE_SHAPE, static::RESOURCE);

        $result = $this->handleWithoutResource($data);

        return ResourceShaper::shape(static::class, static::RESOURCE_SHAPE, static::RESOURCE, $result, $request);
    }

    /**
     * Execute the use case with validation and transaction handling, without shaping the result.
     * BaseController uses it so it can shape the result itself.
     *
     * @param  array<string, mixed>  $data
     * @return TResult
     */
    public function handleWithoutResource(array $data): mixed
    {
        UseCaseExecutionContext::add(static::class, $data);

        $validatedData = $this->validateWithFormRequest($data);

        if (DB::transactionLevel() > self::NO_OPEN_TRANSACTION || ! $this->isTransactional()) {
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
                is_string($rule) => self::STOP_ON_FIRST_FAILURE_RULE . self::RULE_SEPARATOR . $rule,
                is_array($rule) => array_merge([self::STOP_ON_FIRST_FAILURE_RULE], $rule),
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
     * The actual use case logic - to be implemented by concrete classes.
     *
     * @param  array<string, mixed>  $data
     * @return TResult
     */
    abstract protected function execute(array $data);
}
