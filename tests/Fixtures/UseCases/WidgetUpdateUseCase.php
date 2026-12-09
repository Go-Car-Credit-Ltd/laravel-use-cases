<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases;

use Ylsalame\LaravelUseCases\BaseUseCase;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Requests\WidgetRequest;
use Ylsalame\LaravelUseCases\Tests\Fixtures\Resources\PassThroughResource;

/**
 * @extends BaseUseCase<array{acted_on: mixed, client_ip: mixed}>
 */
class WidgetUpdateUseCase extends BaseUseCase
{
    public const REQUEST = WidgetRequest::class;

    public const RESOURCE = PassThroughResource::class;

    protected function execute(array $data): array
    {
        return [
            'acted_on' => $data['widget_id'],
            'client_ip' => $data['client_ip'] ?? null,
        ];
    }
}
