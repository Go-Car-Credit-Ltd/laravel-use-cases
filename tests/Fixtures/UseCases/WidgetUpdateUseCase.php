<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Http\Resources\ResourceShape;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\WidgetRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * @extends BaseUseCase<array{widget_id: string, client_ip?: string|null}, array{acted_on: string, client_ip: string|null}>
 */
final class WidgetUpdateUseCase extends BaseUseCase
{
    public const string REQUEST = WidgetRequest::class;

    public const string RESOURCE = PassThroughResource::class;

    public const ResourceShape RESOURCE_SHAPE = ResourceShape::Single;

    protected function execute(array $data): array
    {
        return [
            'acted_on' => $data['widget_id'],
            'client_ip' => $data['client_ip'] ?? null,
        ];
    }
}
