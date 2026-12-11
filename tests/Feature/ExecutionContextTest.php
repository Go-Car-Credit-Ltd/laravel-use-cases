<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use stdClass;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShaper;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\InternalUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * What the execution context records for the error report.
 */
#[CoversClass(UseCaseExecutionContext::class)]
#[UsesClass(LaravelUseCasesServiceProvider::class)]
#[UsesClass(BaseUseCase::class)]
#[UsesClass(ResourceShaper::class)]
class ExecutionContextTest extends TestCase
{
    public function test_objects_and_resources_in_the_input_are_recorded_as_placeholders(): void
    {
        $stream = fopen('php://memory', 'r');
        self::assertIsResource($stream);

        (new InternalUseCase())->handle(['file' => new stdClass(), 'stream' => $stream, 'name' => 'Ann'], new Request());
        fclose($stream);

        $executions = UseCaseExecutionContext::all();
        self::assertCount(1, $executions);
        self::assertSame(InternalUseCase::class, $executions[0]['useCase']);
        self::assertSame(
            ['file' => '<object:stdClass>', 'stream' => '<resource>', 'name' => 'Ann'],
            $executions[0]['parameters'],
        );
    }
}
