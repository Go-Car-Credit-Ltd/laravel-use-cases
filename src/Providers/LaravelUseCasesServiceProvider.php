<?php

namespace Ylsalame\LaravelUseCases\Providers;

use Illuminate\Support\ServiceProvider;
use Ylsalame\LaravelUseCases\Exceptions\PackageExceptionHandler;
use Ylsalame\LaravelUseCases\Exceptions\UseCaseExceptionHandler;
use Ylsalame\LaravelUseCases\Http\Responses\JsonSuccessResponseHandler;
use Ylsalame\LaravelUseCases\Http\Responses\SuccessResponseHandler;

/**
 * Binds the default handlers. An application swaps one by binding its own implementation of the
 * interface in its own service provider.
 */
class LaravelUseCasesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(UseCaseExceptionHandler::class, PackageExceptionHandler::class);
        $this->app->bindIf(SuccessResponseHandler::class, JsonSuccessResponseHandler::class);
    }
}
