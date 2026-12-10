<?php

namespace Ylsalame\LaravelUseCases;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpFoundation\InputBag;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;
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
     * The UseCaseRequest that validates $data before execute() runs.
     * Required unless the UseCase is internal ($isInternalUseCase = true).
     *
     * @var class-string<UseCaseRequest>|null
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
     * @param  HttpRequest  $request  Handed to REQUEST (its route and user) and to the RESOURCE.
     *                                Inject Illuminate\Http\Request: outside HTTP, such as in a
     *                                queued job, Laravel binds one with no input or route.
     * @return TResult|array<array-key, mixed>|null
     */
    public function handle(array $data, HttpRequest $request): mixed
    {
        if (! $this->shouldTransformWithResource() || static::RESOURCE === null) {
            return $this->handleWithoutResource($data, $request);
        }

        // Checked before execute() so a declaration mistake can't surface after a commit.
        ResourceShaper::declaredShape(static::class, static::RESOURCE_SHAPE, static::RESOURCE);

        $result = $this->handleWithoutResource($data, $request);

        return ResourceShaper::shape(static::class, static::RESOURCE_SHAPE, static::RESOURCE, $result, $request);
    }

    /**
     * Execute the use case with validation and transaction handling, without shaping the result.
     * BaseController uses it so it can shape the result itself.
     *
     * @param  array<string, mixed>  $data
     * @param  HttpRequest  $request  Handed to REQUEST, for its route and user.
     * @return TResult
     */
    public function handleWithoutResource(array $data, HttpRequest $request): mixed
    {
        UseCaseExecutionContext::add(static::class, $data);

        $validatedData = $this->validateWithFormRequest($data, $request);

        if (DB::transactionLevel() > self::NO_OPEN_TRANSACTION || ! $this->isTransactional()) {
            return $this->execute($validatedData);
        }

        return DB::transaction(fn () => $this->execute($validatedData));
    }

    /**
     * Runs REQUEST through Laravel's own FormRequest steps (FormRequest::validateResolved()) on
     * $data, and returns what it validated. Keys the rules do not name are dropped.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function validateWithFormRequest(array $data, HttpRequest $request): array
    {
        $formRequestClass = static::REQUEST;

        // Internal UseCases are exempt from needing a REQUEST. When one is declared anyway,
        // validate as normal. When none is declared, the caller is trusted code.
        if ($formRequestClass === null) {
            if ($this->isInternalUseCase) {
                return $data;
            }

            throw new LogicException(
                static::class . ' declares no REQUEST. Set REQUEST to its UseCaseRequest class, or mark the UseCase internal.'
            );
        }

        Log::info('BaseUseCase - validating with ' . $formRequestClass);

        // A copy of the HTTP request (headers, route, user, session) whose input is $data and
        // nothing else. Every input bag is replaced, not modified: createFrom() shares the
        // original request's JSON bag. Uploaded files are already in $data, so the file bag is
        // emptied: otherwise Laravel fills any blank value in $data with a file of that name.
        $formRequest = $formRequestClass::createFrom($request, new $formRequestClass());
        $formRequest->setJson(new InputBag($data));
        $formRequest->query = new InputBag($data);
        $formRequest->request = new InputBag($data);
        $formRequest->files->replace([]);
        $formRequest->setContainer(app())->setRedirector(app()->make(Redirector::class));

        $formRequest->validateResolved();

        /** @var array<string, mixed> $validated */
        $validated = $formRequest->validated();

        return $validated;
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
