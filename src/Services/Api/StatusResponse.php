<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Api;

use SolutionForest\Flywire\Support\ArrayHelper;

class StatusResponse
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
     * Get the payment ID.
     */
    public function getPaymentId(): ?string
    {
        return $this->stringValue('payment_id');
    }

    /**
     * Get the payment status.
     */
    public function getStatus(): ?string
    {
        return $this->stringValue('status');
    }

    /**
     * Get the amount from (in subunits).
     */
    public function getAmountFrom(): ?string
    {
        return $this->stringValue('amount_from');
    }

    /**
     * Get the currency from.
     */
    public function getCurrencyFrom(): ?string
    {
        return $this->stringValue('currency_from');
    }

    /**
     * Get the amount to (in subunits).
     */
    public function getAmountTo(): ?string
    {
        return $this->stringValue('amount_to');
    }

    /**
     * Get the currency to.
     */
    public function getCurrencyTo(): ?string
    {
        return $this->stringValue('currency_to');
    }

    /**
     * Get the country code.
     */
    public function getCountry(): ?string
    {
        return $this->stringValue('country');
    }

    /**
     * Get the external reference.
     */
    public function getExternalReference(): ?string
    {
        return $this->stringValue('external_reference');
    }

    /**
     * Get the expiration date.
     */
    public function getExpirationDate(): ?string
    {
        return $this->stringValue('expiration_date');
    }

    /**
     * Get the payment method information.
     */
    /**
     * @return array<string, mixed>|null
     */
    public function getPaymentMethod(): ?array
    {
        return $this->arrayValue('payment_method');
    }

    /**
     * Get the custom fields.
     */
    /**
     * @return array<string, mixed>|null
     */
    public function getFields(): ?array
    {
        return $this->arrayValue('fields');
    }

    /**
     * Get the failure reason (for failed payments).
     */
    public function getReason(): ?string
    {
        return $this->stringValue('reason');
    }

    /**
     * Get the failure reason code (for failed payments).
     */
    public function getReasonCode(): ?string
    {
        return $this->stringValue('reason_code');
    }

    /**
     * Get the cancellation reason (for cancelled payments).
     */
    public function getCancellationReason(): ?string
    {
        return $this->stringValue('cancellation_reason');
    }

    /**
     * Check if the payment is in initiated status.
     */
    public function isInitiated(): bool
    {
        return $this->getStatus() === 'initiated';
    }

    /**
     * Check if the payment is processed.
     */
    public function isProcessed(): bool
    {
        return $this->getStatus() === 'processed';
    }

    /**
     * Check if the payment is guaranteed.
     */
    public function isGuaranteed(): bool
    {
        return $this->getStatus() === 'guaranteed';
    }

    /**
     * Check if the payment is delivered.
     */
    public function isDelivered(): bool
    {
        return $this->getStatus() === 'delivered';
    }

    /**
     * Check if the payment failed.
     */
    public function isFailed(): bool
    {
        return $this->getStatus() === 'failed';
    }

    /**
     * Check if the payment was cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->getStatus() === 'cancelled';
    }

    /**
     * Check if the payment was reversed.
     */
    public function isReversed(): bool
    {
        return $this->getStatus() === 'reversed';
    }

    /**
     * Check if the payment is in a final state.
     */
    public function isFinal(): bool
    {
        return in_array($this->getStatus(), ['delivered', 'failed', 'cancelled', 'reversed'], true);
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
            'payment_id' => $this->getPaymentId(),
            'status' => $this->getStatus(),
            'is_final' => $this->isFinal(),
        ];
    }

    private function stringValue(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function arrayValue(string $key): ?array
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) ? ArrayHelper::stringKeys($value) : null;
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
