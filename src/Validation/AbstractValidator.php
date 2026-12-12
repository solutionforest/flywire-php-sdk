<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Validation;

abstract class AbstractValidator
{
    /** @var array<string, list<string>> */
    protected array $errors = [];

    /** @var array<string, mixed> */
    protected array $data = [];

    /**
     * Validate the given data.
     *
     * @param  array<string, mixed>  $data
     */
    public function validate(array $data): ValidationResult
    {
        $this->data = $data;
        $this->errors = [];

        $this->performValidation();

        return new ValidationResult($this->errors);
    }

    /**
     * Perform the actual validation logic.
     */
    abstract protected function performValidation(): void;

    /**
     * Add a validation error.
     */
    protected function addError(string $field, string $message): void
    {
        if (! isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }

        $this->errors[$field][] = $message;
    }

    /**
     * Check if a field is required and present.
     */
    protected function validateRequired(string $field, ?string $customMessage = null): bool
    {
        if (! isset($this->data[$field]) || $this->data[$field] === '') {
            $message = $customMessage ?? "The {$field} field is required.";
            $this->addError($field, $message);

            return false;
        }

        return true;
    }

    /**
     * Validate email format.
     */
    protected function validateEmail(string $field): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        if (! filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "The {$field} must be a valid email address.");

            return false;
        }

        return true;
    }

    /**
     * Validate numeric value.
     */
    protected function validateNumeric(string $field, ?int $min = null, ?int $max = null): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        $rawValue = $this->data[$field];

        if (! is_numeric($rawValue)) {
            $this->addError($field, "The {$field} must be numeric.");

            return false;
        }

        $value = (int) $rawValue;

        if ($min !== null && $value < $min) {
            $this->addError($field, "The {$field} must be at least {$min}.");

            return false;
        }

        if ($max !== null && $value > $max) {
            $this->addError($field, "The {$field} must not exceed {$max}.");

            return false;
        }

        return true;
    }

    /**
     * Validate string length.
     */
    protected function validateStringLength(string $field, ?int $min = null, ?int $max = null): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        $rawValue = $this->data[$field];

        if (! is_string($rawValue)) {
            $this->addError($field, "The {$field} must be a string.");

            return false;
        }

        $length = strlen($rawValue);

        if ($min !== null && $length < $min) {
            $this->addError($field, "The {$field} must be at least {$min} characters.");

            return false;
        }

        if ($max !== null && $length > $max) {
            $this->addError($field, "The {$field} must not exceed {$max} characters.");

            return false;
        }

        return true;
    }

    /**
     * Validate value is in allowed list.
     */
    /**
     * @param  array<int, string>  $allowed
     */
    protected function validateInArray(string $field, array $allowed): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        if (! in_array($this->data[$field], $allowed, true)) {
            $allowedList = implode(', ', $allowed);
            $this->addError($field, "The {$field} must be one of: {$allowedList}.");

            return false;
        }

        return true;
    }

    /**
     * Validate URL format.
     */
    protected function validateUrl(string $field): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        $value = $this->data[$field];

        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            $this->addError($field, "The {$field} must be a valid URL.");

            return false;
        }

        return true;
    }

    /**
     * Validate country code format (ISO Alpha-2).
     */
    protected function validateCountryCode(string $field): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        $value = $this->data[$field];

        if (! is_string($value)) {
            $this->addError($field, "The {$field} must be a valid ISO Alpha-2 country code.");

            return false;
        }

        $countryCode = strtoupper($value);

        if (strlen($countryCode) !== 2 || ! ctype_alpha($countryCode)) {
            $this->addError($field, "The {$field} must be a valid ISO Alpha-2 country code.");

            return false;
        }

        return true;
    }

    /**
     * Validate phone number format.
     */
    protected function validatePhoneNumber(string $field): bool
    {
        if (! isset($this->data[$field])) {
            return true; // Skip if not present
        }

        $phone = $this->data[$field];

        if (! is_string($phone)) {
            $this->addError($field, "The {$field} must be a valid phone number with country code (e.g., +1234567890).");

            return false;
        }

        // Basic phone validation - must start with + and contain only digits, spaces, hyphens, parentheses
        $normalizedPhone = preg_replace('/[\s\-\(\)]/', '', $phone) ?? '';

        if (! preg_match('/^\+[1-9]\d{1,14}$/', $normalizedPhone)) {
            $this->addError($field, "The {$field} must be a valid phone number with country code (e.g., +1234567890).");

            return false;
        }

        return true;
    }

    /**
     * Get validation errors.
     */
    /**
     * @return array<string, list<string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if validation passed.
     */
    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }
}
