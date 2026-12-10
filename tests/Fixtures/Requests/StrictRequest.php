<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Requests;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;

/**
 * Refuses any input key its rules do not name.
 */
#[FailOnUnknownFields]
final class StrictRequest extends UseCaseRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string']];
    }
}
