<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use LogicException;
use Throwable;
use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\EmptyRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * Throws whatever the test put in $toThrow, so each exception type can be sent through an endpoint.
 *
 * @extends BaseUseCase<array{}, never>
 */
final class ThrowingUseCase extends BaseUseCase
{
    public const string REQUEST = EmptyRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    public static ?Throwable $toThrow = null;

    protected function execute(array $data): never
    {
        throw self::$toThrow ?? new LogicException('ThrowingUseCase::$toThrow was not set');
    }
}
