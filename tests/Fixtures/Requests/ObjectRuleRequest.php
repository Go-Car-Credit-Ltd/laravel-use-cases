<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;

/**
 * A rule given as a single rule object, not a string or an array.
 */
class ObjectRuleRequest extends UseCaseRequest
{
    /**
     * @return array<string, In>
     */
    public function rules(): array
    {
        return ['colour' => Rule::in(['red'])];
    }
}
