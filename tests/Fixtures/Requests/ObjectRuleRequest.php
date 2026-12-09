<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * A rule given as a single rule object, not a string or an array.
 */
class ObjectRuleRequest extends FormRequest
{
    /**
     * @return array<string, In>
     */
    public function rules(): array
    {
        return ['colour' => Rule::in(['red'])];
    }
}
