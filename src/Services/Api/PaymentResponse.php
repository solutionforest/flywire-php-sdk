<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Api;

class PaymentResponse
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
     * Get the payment URL for redirection.
     */
    public function getUrl(): ?string
    {
        $url = $this->data['url'] ?? null;

        return is_string($url) ? $url : null;
    }

    /**
     * Get the payment token from the URL.
     */
    public function getToken(): ?string
    {
        $url = $this->getUrl();
        if (! $url) {
            return null;
        }

        $parsedUrl = parse_url($url);
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);

            $token = $queryParams['token'] ?? null;

            return is_string($token) ? $token : null;
        }

        return null;
    }

    /**
     * Get the payment ID from the URL.
     */
    public function getPaymentId(): ?string
    {
        $url = $this->getUrl();
        if (! $url) {
            return null;
        }

        // Extract payment ID from URL path
        $path = parse_url($url, PHP_URL_PATH);
        if ($path && preg_match('/\/orders\/([a-f0-9-]+)/', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Check if the request was successful.
     */
    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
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
     * Get error messages if present.
     */
    public function getErrors(): ?string
    {
        $errors = $this->data['errors'] ?? null;

        return is_string($errors) ? $errors : null;
    }

    /**
     * Check if response contains errors.
     */
    public function hasErrors(): bool
    {
        return isset($this->data['errors']);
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
            'url' => $this->getUrl(),
            'payment_id' => $this->getPaymentId(),
            'token' => $this->getToken(),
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
