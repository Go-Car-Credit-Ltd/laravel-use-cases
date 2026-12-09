<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\NameRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * @extends BaseUseCase<array{greeting: string}>
 */
class GreetUseCase extends BaseUseCase
{
    public const REQUEST = NameRequest::class;

    public const RESOURCE = PassThroughResource::class;

    protected function execute(array $data): array
    {
        $name = $data['name'];

        return ['greeting' => 'Hello ' . (is_string($name) ? $name : '')];
    }
}
