# UseCases for Laravel

Requires PHP 8.3+ and Laravel 13.44.1+ (as of December 2026, the first Laravel 13 release with no published security advisory).

## Installation

```bash
composer require ylsalame/laravel-use-cases
```

Laravel registers `LaravelUseCasesServiceProvider` through package discovery. There is no config file to publish.

## General Principles

UseCases are single-use, business-logic oriented and self-contained functionality holders. They are intended to provide the **lowest denominator** of a business logic to make system maintenance easy, simple and straight-forward.

## Request lifecycle

Using Laravel you would normally have an endpoint that when hit, triggers a Controller that then distributes the workload of validation, UI management, business rules, error handling and response structure.

This library abstracts the common parts of that lifecycle and delegates each to its responsible class:

- Endpoint (Route), with its middleware: authentication and authorisation
- Entry point (Controller method)
- Validation (`UseCaseRequest`, a Form Request)
- Business rules (Use Case)
- Output formatting (Resource)

## Explicit wiring

Every link in the chain is declared. Nothing is inferred from class names, namespaces, folders or the result's runtime type, and nothing is read from config. Put the classes wherever your project's structure says they belong.

- A **controller method** names the UseCase it runs.
- A **UseCase** names its request (`REQUEST`), its Resource (`RESOURCE`) and how its result is shaped (`RESOURCE_SHAPE`).

The constants are natively typed, so PHP itself rejects a value of the wrong type, and PHPStan checks that `REQUEST` names a `UseCaseRequest` and `RESOURCE` a `JsonResource`. The package passes PHPStan level 10 with phpstan-strict-rules and Larastan, and code written against it can too.

## Example

Fetching a list of users.

`routes/api.php`:

```php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user', [UserController::class, 'index'])
    ->middleware(['auth:sanctum', 'can:list-users'])
    ->name('user.index');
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
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;

/**
 * @extends BaseUseCase<array{}, Collection<int, User>>
 */
final class UserIndexUseCase extends BaseUseCase
{
    public const string REQUEST = UserIndexRequest::class;

    public const string RESOURCE = UserResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Collection;

    protected function execute(array $data): Collection
    {
        return User::query()->get();
    }
}
```

`app/Http/Requests/User/UserIndexRequest.php`:

```php
namespace App\Http\Requests\User;

use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;

final class UserIndexRequest extends UseCaseRequest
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

PHP requires each overriding constant to state its type (`public const string REQUEST`); leaving it off is a fatal error.

## UseCase declarations

| Declaration | Default | Meaning |
|---|---|---|
| `public const ?string REQUEST` | `null` | The `UseCaseRequest` that validates `$data`. Required unless the UseCase is internal, and by `handleUntrusted()` even then. |
| `public const ?string RESOURCE` | `null` | The Resource (a `JsonResource`) that shapes the result. Required by every shape except `None`, and must be absent for `None`. |
| `public const ?ResourceShape RESOURCE_SHAPE` | `null` | How the result becomes output (see below). Required for an endpoint, and for `handle()` when `RESOURCE` is declared. |
| `protected bool $isInternalUseCase` | `false` | When `true`, the UseCase cannot be run from an endpoint, and may omit `REQUEST`. |
| `protected bool $autoResource` | `true` | When `false`, `handle()` returns the raw result even when `RESOURCE` is declared. |
| `protected bool $transactional` | `true` | See "Transactions" below. |

### Typed input and result

Each UseCase declares two types with `@extends BaseUseCase<TInput, TResult>`:

- `TInput`: the array `execute()` receives, which is what `REQUEST`'s rules validate into. Use `array{}` when the rules are empty.
- `TResult`: what `execute()` returns, and so what `handleWithoutResource()` returns to its caller.

```php
/**
 * @extends BaseUseCase<array{name: string, email: string, nickname?: string|null}, User>
 */
final class UserCreateUseCase extends BaseUseCase
{
    public const string REQUEST = UserCreateRequest::class;

    protected function execute(array $data): User
    {
        return User::create($data); // $data['name'] is a string to PHPStan
    }
}
```

PHPStan then checks both sides: inside `execute()`, `$data['emial']` is an error; a caller passing `['nmae' => ...]` to `handle()` or `handleWithoutResource()` is an error; and a caller reading the result gets `User`.

What nothing checks is that `REQUEST`'s rules produce `TInput`: PHPStan can't read validation rules, so the package takes the validated array as `TInput` on trust. Keep the two in step by hand: a field the rules make optional or nullable is optional (`?`) or nullable in `TInput`.

### Result shapes

| `ResourceShape` | The result must be | Output |
|---|---|---|
| `Single` | anything | One `RESOURCE` around the whole result, even when it is a list. |
| `Collection` | iterable, and not a paginator | One `RESOURCE` per entry. |
| `Paginated` | an `Illuminate\Pagination\LengthAwarePaginator` | The paginator's page data, with each item in its own `RESOURCE`. |
| `None` | anything | Nothing: the default success handler answers with an empty JSON object (`{}`). |

A result that doesn't match its declared shape is an error; the shape is never worked out from the result.

## Validation

A UseCase's `REQUEST` extends `Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest`, which is a Laravel `FormRequest`. The UseCase runs it through Laravel's own FormRequest steps, so these apply as they would on a controller-injected FormRequest:

- `prepareForValidation()`, `withValidator()`, `after()` and `passedValidation()`;
- `messages()` and `attributes()`;
- FormRequest attributes such as `#[FailOnUnknownFields]`. Every key of `$data` counts as a field, route parameters and controller context included, so with that attribute the rules must name them;
- `$this->route()` and `$this->user()`, which are those of the request passed to the UseCase.

Its input is the UseCase's `$data` and nothing else. Where it differs from a plain FormRequest:

- `rules()` must be declared and return an array; PHP enforces both.
- Every field's rules start with `bail`, so each field reports only its first failing rule.
- `authorize()` is final and always allows: see "Authorisation".
- Keys the rules don't name are dropped before `execute()` sees `$data`.

## Authorisation

Authorise before the UseCase runs, not in its request:

- **Route middleware** decides who may call the endpoint at all: `->middleware(['auth:sanctum', 'can:list-users'])`.
- **The controller method** decides when the check needs a record:

  ```php
  public function update(Request $request, string $project): JsonResponse
  {
      Gate::authorize('update', Project::findOrFail($project));

      return $this->runUseCase(ProjectUpdateUseCase::class, $request);
  }
  ```

  An exception thrown there, before `runUseCase()`, goes to Laravel's own exception handler, which answers 403.

`UseCaseRequest::authorize()` is final. The same request also validates UseCases run from jobs and from other UseCases, where there is often no signed-in user, so it is not where access is decided. Declaring `authorize()` in a subclass is a fatal error when PHP loads the class, so a check written there can't be silently skipped.

An `AuthorizationException` thrown inside a UseCase, for example by `Gate::authorize()` in `execute()`, becomes a 403 error response, or the status the exception carries, such as the 404 of a policy's `denyAsNotFound()`. Laravel's own handler does the same.

## What `runUseCase()` does

1. Collects the input: the request body, then the route parameters, then the `$context` array the controller passes. Later sources win on a key clash, so a body field can't override a route parameter, and neither can override context the controller supplies.
2. Refuses an internal UseCase, and checks that `RESOURCE_SHAPE` is declared and agrees with `RESOURCE`. These checks run before `execute()`, so a declaration mistake can't surface after the UseCase has committed.
3. Validates the input with `REQUEST` (see "Validation"). A failure becomes a 422 response.
4. Runs `execute()` inside a database transaction (see "Transactions").
5. Shapes the result as `RESOURCE_SHAPE` declares.
6. Builds the response with the bound `SuccessResponseHandler`. An `HttpResponseException` is re-thrown untouched for Laravel to send; any other exception goes to the bound `UseCaseExceptionHandler`.

### Request data the UseCase needs

The UseCase only sees `$data`. When it needs something from the HTTP request itself, such as the client IP, the controller passes it as context, and the request's rules name it:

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

When one UseCase needs logic another already holds, call it directly instead of duplicating the logic. Which method you call depends on whether your data already has the other UseCase's `TInput` shape.

Data you built yourself, from typed values, has that shape, and PHPStan checks it:

```php
$project = $this->projectCreate->handleWithoutResource(
    ['name' => $data['name'], 'owner_id' => $user->id],
    $this->request,
);
```

Data nothing has checked yet, such as a CSV row or a decoded payload, goes to `handleUntrusted()`, where the other UseCase's `REQUEST` validates it at runtime. For example, a CSV import UseCase calling the single-record create UseCase for each row:

```php
public function __construct(
    private readonly ProjectCreateUseCase $projectCreate,
    private readonly Request $request,
) {
}

protected function execute(array $data): int
{
    foreach ($data['rows'] as $row) {
        $this->projectCreate->handleUntrusted($row, $this->request);
    }

    return count($data['rows']);
}
```

- `handleWithoutResource($data, $request)` takes `TInput`, validates it and runs `execute()`, and returns its raw `TResult`.
- `handleUntrusted($data, $request)` does the same for any `array<string, mixed>`. A UseCase with no `REQUEST` refuses it with a `LogicException`, internal or not, because nothing would check the data. `runUseCase()` uses it for the request body.
- `handle($data, $request)` takes `TInput` like `handleWithoutResource()` and, when `RESOURCE` is declared and `$autoResource` is `true`, shapes the result exactly as an endpoint would, returning its array form.

All three hand `$request` to `REQUEST`, for its route and user, and `handle()` also hands it to the Resource; nothing is read from the global request. Inject `Illuminate\Http\Request` through the constructor: in an HTTP request it is the current request; in a queued job or an Artisan command, Laravel binds a request with no input or route, whose user is whoever the auth guard holds (normally nobody).

## Transactions

You don't open transactions yourself: `execute()` runs inside one. Called from inside another UseCase's transaction, it joins that transaction.

Read-only UseCases may opt out with `protected bool $transactional = false;`. When such a UseCase is the outermost call, `execute()` runs with no database transaction (no `BEGIN` or `COMMIT`), so its SELECTs can use a read connection. Called from inside another UseCase's transaction, it joins that transaction as before. Only use it for UseCases that never write: outside a transaction nothing is rolled back, and `DB::afterCommit()` callbacks, dispatched jobs and events run at once.

## Error responses

`PackageExceptionHandler` logs every exception it receives as one line (exception, request, route, trace and the UseCases that ran) and answers with a body built by `Ylsalame\LaravelUseCases\Http\Responses\ErrorResponseBody`:

```json
{
    "status": "failure",
    "statusCode": 404,
    "message": "Target record not found",
    "data": null,
    "requestId": "6757f1c2a9b3e",
    "timestamp": 1765360834.512,
    "errorData": []
}
```

| Exception | Status | `message` |
|---|---|---|
| `ValidationException` | 422 | absent; `errors` holds the messages by field |
| `AuthenticationException` | 401 | `unauthorized` |
| `AuthorizationException` | 403, or the status it carries | the exception's message |
| `NotFoundHttpException` | 404 | the exception's message |
| `ModelNotFoundException` | 422 | `Target record not found` |
| any other `HttpException` | its status | the exception's message |
| anything else | 500 | `An unexpected error has happened` |

- `requestId` echoes the caller's `X-Request-ID` header, or is generated.
- With `app.debug` `true`, `errorData` carries the logged detail and the body has `"debug": true`. Otherwise `errorData` is empty.
- If building the response itself fails, the answer is a 500 in the same shape whose message is the package error code `Error code A-0034`.

The keys are constants on `ErrorResponseBody` (`KEY_STATUS`, `KEY_ERRORS`, ...); the messages are constants on `PackageExceptionHandler` (`MESSAGE_UNEXPECTED`, ...).

## Changing the responses

Responses are changed by binding an interface in your own service provider. There is no config file.

**Success responses.** By default the shaped result is the unwrapped JSON body. To wrap it:

```php
$this->app->bind(SuccessResponseHandler::class, MyEnvelopeResponseHandler::class);
```

**Error responses.** To replace the handler, bind your own `UseCaseExceptionHandler`. To adjust it instead, inject `PackageExceptionHandler` into your handler and change the response it returns:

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
- Access data by key: `$data['project_uuid']`, `$data['name']`. Each key's type comes from `TInput` (see "Typed input and result").
- Don't wrap logic in try/catch to build error responses: `runUseCase()` already hands every exception to the exception handler.

## Best practices

- Keep UseCases focused on a single responsibility.
- Use dependency injection for other UseCases when needed.
- Return the appropriate data type (Model, Collection, array, void) and declare it, with the input shape, in `@extends BaseUseCase<TInput, TResult>`.

## Development

- `composer test` runs the test suite.
- `composer coverage` prints line coverage; it needs a coverage driver (PCOV or Xdebug).
- Every test class declares what it tests with `#[CoversClass]`, and every other package class it runs with `#[UsesClass]`. Coverage counts only what a test declares it covers. `phpunit.xml.dist` fails the run when a test has no `#[CoversClass]` (checked on every run) or runs a package class it doesn't list (checked only when coverage is collected, so run `composer coverage` before pushing).
- `composer analyse` runs PHPStan (level 10, phpstan-strict-rules, Larastan) on `src/` and `tests/`.
