<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Fixtures\Requests;

use Illuminate\Validation\Validator;
use Ylsalame\LaravelUseCases\Http\Requests\UseCaseRequest;

/**
 * Uses each FormRequest step a UseCase must run: prepareForValidation() normalises "code" and
 * copies the route's widget_id, after() rejects one value, passedValidation() records that it ran.
 */
final class HookedRequest extends UseCaseRequest
{
    public const string TAKEN_CODE = 'taken';

    public static bool $passed = false;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:5'],
            'route_widget' => ['nullable', 'string'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('code') === self::TAKEN_CODE) {
                    $validator->errors()->add('code', 'The code is taken.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        $this->merge([
            'code' => is_string($code) ? strtolower(trim($code)) : $code,
            'route_widget' => $this->route('widget_id'),
        ]);
    }

    protected function passedValidation(): void
    {
        self::$passed = true;
    }
}
