<?php

namespace Ylsalame\LaravelUseCases\Http\Responses;

/**
 * The body of every error response the package handler sends: one shape, built in one place.
 * An application that decorates the handler reads and writes the body through these keys.
 */
final readonly class ErrorResponseBody
{
    /** The "status" value of every error response. */
    public const string STATUS_FAILURE = 'failure';

    public const string KEY_STATUS = 'status';

    public const string KEY_STATUS_CODE = 'statusCode';

    /** Absent for a validation failure, which carries KEY_ERRORS instead. */
    public const string KEY_MESSAGE = 'message';

    /** Always null: an error response carries no result. */
    public const string KEY_DATA = 'data';

    public const string KEY_REQUEST_ID = 'requestId';

    public const string KEY_TIMESTAMP = 'timestamp';

    /** Exception detail. Empty unless app.debug is true. */
    public const string KEY_ERROR_DATA = 'errorData';

    /** Validation errors, keyed by field. Present only for a validation failure. */
    public const string KEY_ERRORS = 'errors';

    /** Present, and true, only when app.debug is true. */
    public const string KEY_DEBUG = 'debug';

    /**
     * @param  string|null  $message  Null for a validation failure.
     * @param  array<array-key, mixed>  $errorData
     * @param  array<string, array<string>>|null  $errors  Validation errors, or null.
     */
    public function __construct(
        public int $statusCode,
        public ?string $message,
        public string $requestId,
        public float $timestamp,
        public array $errorData,
        public ?array $errors,
        public bool $debug,
    ) {
    }

    /**
     * @return array{
     *     status: 'failure',
     *     statusCode: int,
     *     message?: string,
     *     data: null,
     *     requestId: string,
     *     timestamp: float,
     *     errorData: array<array-key, mixed>,
     *     errors?: array<string, array<string>>,
     *     debug?: true,
     * }
     */
    public function toArray(): array
    {
        $body = [
            self::KEY_STATUS => self::STATUS_FAILURE,
            self::KEY_STATUS_CODE => $this->statusCode,
        ];

        if ($this->message !== null) {
            $body[self::KEY_MESSAGE] = $this->message;
        }

        $body += [
            self::KEY_DATA => null,
            self::KEY_REQUEST_ID => $this->requestId,
            self::KEY_TIMESTAMP => $this->timestamp,
            self::KEY_ERROR_DATA => $this->errorData,
        ];

        if ($this->errors !== null) {
            $body[self::KEY_ERRORS] = $this->errors;
        }

        if ($this->debug) {
            $body[self::KEY_DEBUG] = true;
        }

        return $body;
    }
}
