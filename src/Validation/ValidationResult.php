<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Validation;

class ValidationResult
{
    /** @var array<string, list<string>> */
    private array $errors;

    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(array $errors = [])
    {
        $this->errors = $errors;
    }

    /**
     * Check if validation passed (no errors).
     */
    public function isValid(): bool
    {
        return empty($this->errors);
    }

    /**
     * Check if validation failed (has errors).
     */
    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }

    /**
     * Get all validation errors.
     *
     * @return array<string, list<string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get errors for a specific field.
     *
     * @return list<string>
     */
    public function getFieldErrors(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    /**
     * Check if a specific field has errors.
     */
    public function hasFieldErrors(string $field): bool
    {
        return isset($this->errors[$field]) && ! empty($this->errors[$field]);
    }

    /**
     * Get the first error message for a field.
     */
    public function getFirstFieldError(string $field): ?string
    {
        $fieldErrors = $this->getFieldErrors($field);

        return $fieldErrors[0] ?? null;
    }

    /**
     * Get all error messages as a flat array.
     *
     * @return list<string>
     */
    public function getAllMessages(): array
    {
        $messages = [];
        foreach ($this->errors as $fieldErrors) {
            $messages = array_merge($messages, $fieldErrors);
        }

        return $messages;
    }

    /**
     * Get the first error message.
     */
    public function getFirstMessage(): ?string
    {
        $allMessages = $this->getAllMessages();

        return $allMessages[0] ?? null;
    }

    /**
     * Convert errors to string representation.
     */
    public function __toString(): string
    {
        if ($this->isValid()) {
            return 'Validation passed';
        }

        $output = "Validation failed:\n";
        foreach ($this->errors as $field => $fieldErrors) {
            foreach ($fieldErrors as $error) {
                $output .= "- {$field}: {$error}\n";
            }
        }

        return rtrim($output);
    }

    /**
     * Convert to array format.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'valid' => $this->isValid(),
            'errors' => $this->errors,
        ];
    }

    /**
     * Convert to JSON format.
     */
    public function toJson(): string
    {
        $json = json_encode($this->toArray(), JSON_PRETTY_PRINT);

        return $json !== false ? $json : '{}';
    }
}
