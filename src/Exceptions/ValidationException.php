<?php

namespace SolutionForest\Flywire\Exceptions;

class ValidationException extends FlywireException
{
    /** @var array<string, list<string>> */
    protected array $errors = [];

    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message = 'Validation failed.', array $errors = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }

    /**
     * Get validation errors.
     *
     * @return array<string, list<string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
