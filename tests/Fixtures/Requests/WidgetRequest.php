<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Requests;

use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;

class WidgetRequest extends UseCaseRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'widget_id' => ['required', 'string'],
            'client_ip' => ['nullable', 'string'],
        ];
    }
}
