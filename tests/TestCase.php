<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests;

use Illuminate\Routing\Router;
use Orchestra\Testbench\TestCase as Orchestra;
use Ylsalame\LaravelUseCases\Providers\LaravelUseCasesServiceProvider;
use Ylsalame\LaravelUseCases\Support\UseCaseExecutionContext;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Controllers\WidgetController;
use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoResourceUseCase;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        NoResourceUseCase::$executed = false;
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
     * Every UseCase opens a transaction. Testbench's default connection is MySQL on Laravel 10, so
     * pin its in-memory SQLite "testing" connection for all supported versions.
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
        $router->get('/internal', [WidgetController::class, 'internal']);
        $router->get('/list', [WidgetController::class, 'list']);
        $router->get('/list-as-single', [WidgetController::class, 'listAsSingle']);
        $router->get('/paginated', [WidgetController::class, 'paginated']);
        $router->get('/failing', [WidgetController::class, 'failing']);
    }
}
