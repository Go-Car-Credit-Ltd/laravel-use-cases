<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests;

use Illuminate\Routing\Router;
use Orchestra\Testbench\TestCase as Orchestra;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Controllers\WidgetController;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\HookedRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Support\ExecutionRecorder;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\ThrowingUseCase;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        ExecutionRecorder::$executed = false;
        ThrowingUseCase::$toThrow = null;
        HookedRequest::$passed = false;
        UseCaseExecutionContext::clear();
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LaravelUseCasesServiceProvider::class];
    }

    /**
     * Every UseCase opens a transaction: use Testbench's in-memory SQLite "testing" connection.
     *
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
    }

    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('/greet', [WidgetController::class, 'greet']);
        $router->post('/widgets/{widget_id}', [WidgetController::class, 'update']);
        $router->post('/widgets/{widget_id}/with-ip', [WidgetController::class, 'updateWithClientIp']);
        $router->get('/without-resource', [WidgetController::class, 'withoutResource']);
        $router->get('/without-shape', [WidgetController::class, 'withoutShape']);
        $router->get('/none-shape-with-resource', [WidgetController::class, 'noneShapeWithResource']);
        $router->get('/internal', [WidgetController::class, 'internal']);
        $router->get('/list', [WidgetController::class, 'list']);
        $router->get('/single-list', [WidgetController::class, 'singleList']);
        $router->get('/paginated', [WidgetController::class, 'paginated']);
        $router->get('/nothing', [WidgetController::class, 'nothing']);
        $router->get('/collection-given-scalar', [WidgetController::class, 'collectionGivenScalar']);
        $router->get('/collection-given-paginator', [WidgetController::class, 'collectionGivenPaginator']);
        $router->get('/paginated-given-array', [WidgetController::class, 'paginatedGivenArray']);
        $router->get('/failing', [WidgetController::class, 'failing']);
        $router->get('/throwing', [WidgetController::class, 'throwing']);
        $router->post('/hooked/{widget_id}', [WidgetController::class, 'hooked']);
    }
}
