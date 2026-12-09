# UseCases for Laravel

## General Principles

UseCases are single-use, business-logic oriented and self-contained functionality holders. They are intended to provide the **lowest denominator** of a business logic to make system maintenance easy, simple and straight-forward.

## Request lifecycle

Using Laravel you would normally have an endpoint that when hit, triggers a Controller that then distributes the workload of validation, UI management, business rules, error handling and response structure.

This library abstracts the common parts of that lifecycle and delegates each to its responsible class:

- Endpoint (Route)
- Entry point (Controller method)
- Validation (Form Request)
- Business rules (Use Case)
- Output formatting (Resource)

## Explicit wiring

Every link in the chain is declared with `::class`. Nothing is inferred from class names, namespaces or folders, and nothing is read from config. Put the classes wherever your project's structure says they belong.

- A **controller method** names the UseCase it runs.
- A **UseCase** names its Form Request (`REQUEST`) and its Resource (`RESOURCE`).

Because every link is a class reference, your IDE can follow it and PHPStan can check it. The package itself passes PHPStan level 9 (with Larastan), and code written against it can too.

## Example

Fetching a list of users.

`routes/api.php`:

```php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user', [UserController::class, 'index'])->name('user.index');
```

`app/Http/Controllers/UserController.php`:

```php
namespace App\Http\Controllers;

use App\UseCases\User\UserIndexUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;

final class UserController extends BaseController
{
    public function index(Request $request): JsonResponse
    {
        return $this->runUseCase(UserIndexUseCase::class, $request);
    }
}
```

`app/UseCases/User/UserIndexUseCase.php`:

```php
namespace App\UseCases\User;

use App\Http\Requests\User\UserIndexRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Ylsalame\LaravelUseCases\BaseUseCase;

/**
 * @extends BaseUseCase<Collection<int, User>>
 */
final class UserIndexUseCase extends BaseUseCase
{
    public const REQUEST = UserIndexRequest::class;

    public const RESOURCE = UserResource::class;

    protected function execute(array $data): Collection
    {
        return User::query()->get();
    }
}
```

`app/Http/Requests/User/UserIndexRequest.php`:

```php
namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

final class UserIndexRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
```

`RESOURCE` must be a `JsonResource` subclass, and `REQUEST` a `FormRequest` subclass. PHPStan reports a constant that names anything else.

## UseCase declarations

| Declaration | Default | Meaning |
|---|---|---|
| `public const REQUEST` | `null` | The FormRequest whose `rules()` validate `$data`. Required unless the UseCase is internal. |
| `public const RESOURCE` | `null` | The Resource that shapes the result. Required for an endpoint. Optional for `handle()`, which then returns the raw result. |
| `public const RESOURCE_AS_SINGLE` | `false` | When `true`, an endpoint puts the whole result in one Resource, even when it is a list, a countable object or a paginator. |
| `protected bool $isInternalUseCase` | `false` | When `true`, the UseCase cannot be run from an endpoint, and may omit `REQUEST`. |
| `protected bool $autoResource` | `true` | When `false`, `handle()` returns the raw result even when `RESOURCE` is set. |
| `protected bool $transactional` | `true` | See "Transactions" below. |

Declare what `execute()` returns with `@extends BaseUseCase<TResult>`. `handleWithoutResource()` then returns `TResult` to callers, so a UseCase that calls another one gets a typed result.

## What `runUseCase()` does

1. Collects the input: the request body, then the route parameters, then the `$context` array the controller passes. Later sources win on a key clash, so a body field can't override a route parameter, and neither can override context the controller supplies.
2. Refuses an internal UseCase, and a UseCase with no `RESOURCE`. Both are checked before `execute()` runs.
3. Validates the input with the `REQUEST` rules. Keys the rules don't name are dropped. A failure becomes a 422 response.
4. Runs `execute()` inside a database transaction (see "Transactions").
5. Shapes the result with `RESOURCE`: a paginator keeps its page data with each item shaped; a list or countable result becomes a Resource collection; anything else becomes one Resource.
6. Builds the response with the bound `SuccessResponseHandler`. Any exception goes to the bound `UseCaseExceptionHandler`.

### Request data the UseCase needs

The UseCase only sees `$data`. When it needs something from the HTTP request itself, such as the client IP, the controller passes it as context, and the FormRequest's rules name it:

```php
public function store(Request $request): JsonResponse
{
    return $this->runUseCase(OrderStoreUseCase::class, $request, [
        'client_ip' => $request->ip(),
    ]);
}
```

Context is merged last, so a caller can't forge it by sending `client_ip` in the body.

## Calling a UseCase from code

When one UseCase needs logic another already holds, call it directly instead of duplicating the logic. For example, a CSV import UseCase can call the single-record create UseCase for each row:

```php
$project = $this->projectCreate->handle($row);
```

- `handle($data)` validates with `REQUEST`, runs `execute()` and, when `RESOURCE` is set and `$autoResource` is `true`, returns the Resource's array form.
- `handleWithoutResource($data)` validates and runs `execute()`, and returns its raw, typed result.

Inject the UseCase through the constructor.

## Transactions

You don't open transactions yourself: `execute()` runs inside one. Called from inside another UseCase's transaction, it joins that transaction.

Read-only UseCases may opt out with `protected bool $transactional = false;`. When such a UseCase is the outermost call, `execute()` runs with no database transaction (no `BEGIN` or `COMMIT`), so its SELECTs can use a read connection. Called from inside another UseCase's transaction, it joins that transaction as before. Only use it for UseCases that never write: outside a transaction nothing is rolled back, and `DB::afterCommit()` callbacks, dispatched jobs and events run at once.

## Changing the responses

Responses are changed by binding an interface in your own service provider. There is no config file.

**Success responses.** By default the shaped result is the unwrapped JSON body. To wrap it:

```php
$this->app->bind(SuccessResponseHandler::class, MyEnvelopeResponseHandler::class);
```

**Error responses.** By default `PackageExceptionHandler` builds a structured JSON error (with debug detail when `app.debug` is on). To replace it, bind your own `UseCaseExceptionHandler`. To adjust it instead, inject `PackageExceptionHandler` into your handler and change the response it returns:

```php
final class MyExceptionHandler implements UseCaseExceptionHandler
{
    public function __construct(private readonly PackageExceptionHandler $package)
    {
    }

    public function handle(Throwable $exception, array $data, Request $request): JsonResponse
    {
        $response = $this->package->handle($exception, $data, $request);
        // ...adjust $response...
        return $response;
    }
}

$this->app->bind(UseCaseExceptionHandler::class, MyExceptionHandler::class);
```

## Method implementation

- A UseCase has one method: `execute(array $data)`.
- UseCases do **NOT** receive single named parameters; everything comes in `$data`.
- Access data by key: `$data['project_uuid']`, `$data['name']`.
- Don't wrap logic in try/catch to build error responses: `runUseCase()` already hands every exception to the exception handler.

## Model access patterns

- Use `Project::findByUuid($uuid)` for models that don't require scoping (do not have a trait called HasFrom{Object}Scope).
- Always handle the case where models might not exist and raise errors when needed.

## Best practices

- Keep UseCases focused on a single responsibility.
- Use dependency injection for other UseCases when needed.
- Return the appropriate data type (Model, Collection, array, void) and declare it in `@extends BaseUseCase<...>`.

## Upgrading from the inference-based version

This version removes naming-based inference and the config file. Each app needs these changes:

1. **Controllers:** replace the empty controller with one typed method per route, each calling `$this->runUseCase(TheUseCase::class, $request)`. `BaseController` is now abstract and has no `__call`.
2. **UseCases:** add `REQUEST` and `RESOURCE` constants naming the classes the old naming convention pointed at.
3. **Resource defaults:** endpoints ending in `Update` or `Delete` used to fall back to `App\Http\Resources\General\NullResource`, `Create` to `General\SingleUuidResource`, and `Dependencies` to `General\DependenciesResource`. Name those classes in `RESOURCE` explicitly. For a former `*Dependencies` UseCase also set `RESOURCE_AS_SINGLE = true`.
4. **Resources** must extend `JsonResource`.
5. **Config:** delete `config/laravel-use-cases.php` if you published it. `error_handler_mode`/`error_handler_class`/`error_handler_wrapper_class` and `success_response_handler_class` become interface bindings (see "Changing the responses"). `UseCaseExceptionHandlerWrapper` is gone: decorate `PackageExceptionHandler` instead.
6. **Custom exception handlers:** `UseCaseExceptionHandler::handle()` now receives `(Throwable $exception, array $data, Request $request)`.
7. **`require_test_class`** is gone. Enforce test coverage with your test suite instead.
