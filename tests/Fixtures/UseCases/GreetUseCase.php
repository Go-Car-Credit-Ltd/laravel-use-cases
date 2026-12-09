<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\NameRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * @extends BaseUseCase<array{greeting: string}>
 */
final class GreetUseCase extends BaseUseCase
{
    public const string REQUEST = NameRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected function execute(array $data): array
    {
        $name = $data['name'];

        return ['greeting' => 'Hello ' . (is_string($name) ? $name : '')];
    }
}
