<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Callback;

class CallbackResponse
{
    private bool $success;

    private ?string $message;

    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(bool $success = true, ?string $message = null, array $data = [])
    {
        $this->success = $success;
        $this->message = $message;
        $this->data = $data;
    }

    /**
     * Check if the callback was processed successfully.
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * Get the response message.
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * Get additional response data.
     */
    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Set additional data.
     */
    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Add a data field.
     */
    public function addData(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * Get the HTTP status code for this response.
     */
    public function getHttpStatusCode(): int
    {
        return $this->success ? 200 : 400;
    }

    /**
     * Send the HTTP response.
     */
    public function send(): void
    {
        http_response_code($this->getHttpStatusCode());
        header('Content-Type: application/json');
        echo $this->toJson();
    }

    /**
     * Convert to array format.
     */
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $response = [
            'success' => $this->success,
        ];

        if ($this->message !== null) {
            $response['message'] = $this->message;
        }

        if (! empty($this->data)) {
            $response['data'] = $this->data;
        }

        return $response;
    }

    /**
     * Convert to JSON string.
     */
    public function toJson(): string
    {
        $json = json_encode($this->toArray(), JSON_PRETTY_PRINT);

        return $json !== false ? $json : '{}';
    }

    /**
     * Create a success response.
     */
    /**
     * @param  array<string, mixed>  $data
     */
    public static function success(?string $message = null, array $data = []): self
    {
        return new self(true, $message ?? 'Callback processed successfully', $data);
    }

    /**
     * Create an error response.
     */
    /**
     * @param  array<string, mixed>  $data
     */
    public static function error(string $message, array $data = []): self
    {
        return new self(false, $message, $data);
    }

    /**
     * Create a validation error response.
     */
    /**
     * @param  array<string, mixed>  $errors
     */
    public static function validationError(array $errors): self
    {
        return new self(false, 'Validation failed', ['errors' => $errors]);
    }

    /**
     * Create an authentication error response.
     */
    public static function authenticationError(): self
    {
        return new self(false, 'Authentication failed');
    }
}
