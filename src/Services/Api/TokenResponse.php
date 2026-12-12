<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Api;

use SolutionForest\Flywire\Support\ArrayHelper;

class TokenResponse
{
    /** @var array<string, mixed> */
    private array $data;

    private int $statusCode;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(array $data, int $statusCode)
    {
        $this->data = $data;
        $this->statusCode = $statusCode;
    }

    /**
     * Get the generated token.
     */
    public function getToken(): ?string
    {
        $token = $this->data['token'] ?? null;

        return is_string($token) ? $token : null;
    }

    /**
     * Check if the token generation was successful.
     */
    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300 && $this->getToken() !== null;
    }

    /**
     * Get the HTTP status code.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get all response data.
     */
    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Get a specific data field.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * Get error information if present.
     *
     * @return array<string, mixed>|null
     */
    public function getErrors(): ?array
    {
        $errors = $this->data['errors'] ?? null;

        return is_array($errors) ? ArrayHelper::stringKeys($errors) : null;
    }

    /**
     * Check if response contains errors.
     */
    public function hasErrors(): bool
    {
        return isset($this->data['errors']);
    }

    /**
     * Get the first error message.
     */
    public function getFirstError(): ?string
    {
        $errors = $this->getErrors();
        if ($errors !== null && $errors !== []) {
            $firstError = reset($errors);
            if (is_array($firstError) && isset($firstError['message']) && is_string($firstError['message'])) {
                return $firstError['message'];
            }
            if (is_string($firstError)) {
                return $firstError;
            }
        }

        return null;
    }

    /**
     * Get error URL if present.
     */
    public function getErrorUrl(): ?string
    {
        $url = $this->data['url'] ?? null;

        return is_string($url) ? $url : null;
    }

    /**
     * Convert to array.
     */
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status_code' => $this->statusCode,
            'data' => $this->data,
            'successful' => $this->isSuccessful(),
            'token' => $this->getToken(),
            'has_errors' => $this->hasErrors(),
        ];
    }

    /**
     * Convert to JSON string.
     */
    public function toJson(): string
    {
        $json = json_encode($this->toArray(), JSON_PRETTY_PRINT);

        return $json !== false ? $json : '{}';
    }
}
