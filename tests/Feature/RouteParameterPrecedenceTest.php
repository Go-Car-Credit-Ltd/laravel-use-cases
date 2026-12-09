<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Controllers\BaseController;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * A path segment identifies the resource being addressed, so it must win over a body
 * field of the same name.
 *
 * BaseController hands the use case array_merge(body, routeParameters, context). With body and
 * route reversed — as it once was — POST /widgets/from-url carrying {"widget_id": "from-body"}
 * acted on "from-body" and the URL was decorative. Every endpoint whose route parameter
 * identifies a record was affected, and anything keyed on the URL (logging, auditing,
 * authorisation) was bypassable by the caller supplying the field in the payload.
 *
 * Context the controller supplies itself (such as the client IP) is merged last, for the same
 * reason: the caller must not be able to forge it.
 */
#[CoversClass(BaseController::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(JsonSuccessResponseHandler::class)]
#[UsesClass(ResourceShaper::class)]
#[UsesClass(UseCaseExecutionContext::class)]
class RouteParameterPrecedenceTest extends TestCase
{
    public function test_a_body_field_cannot_override_a_route_parameter(): void
    {
        $response = $this->postJson('/widgets/from-url', ['widget_id' => 'from-body']);

        $response->assertStatus(200);
        self::assertSame(
            'from-url',
            $response->json('acted_on'),
            'the path segment must identify the resource, not the payload',
        );
    }

    public function test_the_route_parameter_is_still_passed_when_the_body_is_silent(): void
    {
        $response = $this->postJson('/widgets/from-url', []);

        $response->assertStatus(200);
        self::assertSame('from-url', $response->json('acted_on'));
    }

    public function test_a_body_field_cannot_forge_controller_context(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->postJson('/widgets/w-1/with-ip', ['client_ip' => '198.51.100.1']);

        $response->assertStatus(200);
        self::assertSame(
            '203.0.113.7',
            $response->json('client_ip'),
            'context the controller supplies must win over the payload',
        );
    }
}
