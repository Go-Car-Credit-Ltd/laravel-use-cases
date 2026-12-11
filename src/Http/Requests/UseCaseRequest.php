<?php

namespace Ylsalame\LaravelUseCases\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The FormRequest a UseCase names as its REQUEST. The UseCase runs it through Laravel's own
 * FormRequest steps, so prepareForValidation(), withValidator(), after(), passedValidation(),
 * messages(), attributes() and the FormRequest attributes (such as #[FailOnUnknownFields]) all
 * apply, and $this->route() and $this->user() are those of the HTTP request.
 */
abstract class UseCaseRequest extends FormRequest
{
    /**
     * Laravel's rule that stops validating an attribute at its first failing rule. Every rule
     * set gets it, so each field reports one error.
     */
    private const string STOP_ON_FIRST_FAILURE_RULE = 'bail';

    /** Laravel's separator between rules in a string-form rule set. */
    private const string RULE_SEPARATOR = '|';

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    /**
     * Not the place for authorisation. Authorise with route middleware (auth, can:) or in the
     * controller method before runUseCase(). The same request also validates UseCases run from
     * jobs and from other UseCases, where there is often no signed-in user. Final, so a subclass that
     * declares its own authorize() fails when PHP loads it, rather than being ignored.
     */
    final public function authorize(): bool
    {
        return true;
    }

    /**
     * rules(), with "bail" added to each attribute's rules.
     *
     * @return array<string, mixed>
     */
    protected function validationRules(): array
    {
        $rules = [];
        foreach ($this->rules() as $attribute => $rule) {
            $rules[$attribute] = match (true) {
                is_string($rule) => self::STOP_ON_FIRST_FAILURE_RULE . self::RULE_SEPARATOR . $rule,
                is_array($rule) => array_merge([self::STOP_ON_FIRST_FAILURE_RULE], $rule),
                default => $rule,
            };
        }

        return $rules;
    }
}
