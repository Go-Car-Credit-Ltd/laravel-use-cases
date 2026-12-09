<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * rules() returns a string, not an array.
 */
class StringRulesRequest extends FormRequest
{
    public function rules(): string
    {
        return 'required';
    }
}
