<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Callback;

use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Support\ArrayHelper;

class CallbackPayload
{
    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Get the event type.
     */
    public function getEventType(): ?string
    {
        return $this->stringValue($this->data, 'event_type');
    }

    /**
     * Get the event date.
     */
    public function getEventDate(): ?string
    {
        return $this->stringValue($this->data, 'event_date');
    }

    /**
     * Get the event resource.
     */
    public function getEventResource(): ?string
    {
        return $this->stringValue($this->data, 'event_resource');
    }

    /**
     * Get the payment data.
     */
    /**
     * @return array<string, mixed>|null
     */
    public function getData(): ?array
    {
        $data = $this->data['data'] ?? null;

        return is_array($data) ? ArrayHelper::stringKeys($data) : null;
    }

    /**
     * Get the payment ID.
     */
    public function getPaymentId(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'payment_id');
    }

    /**
     * Get the payment status.
     */
    public function getStatus(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'status');
    }

    /**
     * Get the amount from (in subunits).
     */
    public function getAmountFrom(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'amount_from');
    }

    /**
     * Get the currency from.
     */
    public function getCurrencyFrom(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'currency_from');
    }

    /**
     * Get the amount to (in subunits).
     */
    public function getAmountTo(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'amount_to');
    }

    /**
     * Get the currency to.
     */
    public function getCurrencyTo(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'currency_to');
    }

    /**
     * Get the country code.
     */
    public function getCountry(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'country');
    }

    /**
     * Get the external reference.
     */
    public function getExternalReference(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'external_reference');
    }

    /**
     * Get the expiration date.
     */
    public function getExpirationDate(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'expiration_date');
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
        return $this->stringValue($this->getData() ?? [], 'reason');
    }

    /**
     * Get the failure reason code (for failed payments).
     */
    public function getReasonCode(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'reason_code');
    }

    /**
     * Get the cancellation reason (for cancelled payments).
     */
    public function getCancellationReason(): ?string
    {
        return $this->stringValue($this->getData() ?? [], 'cancellation_reason');
    }

    /**
     * Get a specific field from the custom fields.
     */
    public function getField(string $fieldName): ?string
    {
        $fields = $this->getFields();

        return $fields === null ? null : $this->stringValue($fields, $fieldName);
    }

    /**
     * Get the student ID from custom fields.
     */
    public function getStudentId(): ?string
    {
        return $this->getField('student_id');
    }

    /**
     * Get the student first name from custom fields.
     */
    public function getStudentFirstName(): ?string
    {
        return $this->getField('student_first_name');
    }

    /**
     * Get the student last name from custom fields.
     */
    public function getStudentLastName(): ?string
    {
        return $this->getField('student_last_name');
    }

    /**
     * Get the student email from custom fields.
     */
    public function getStudentEmail(): ?string
    {
        return $this->getField('student_email');
    }

    /**
     * Check if the payment is in initiated status.
     */
    public function isInitiated(): bool
    {
        return $this->getStatus() === Constants::STATUS_INITIATED;
    }

    /**
     * Check if the payment is processed.
     */
    public function isProcessed(): bool
    {
        return $this->getStatus() === Constants::STATUS_PROCESSED;
    }

    /**
     * Check if the payment is guaranteed.
     */
    public function isGuaranteed(): bool
    {
        return $this->getStatus() === Constants::STATUS_GUARANTEED;
    }

    /**
     * Check if the payment is delivered.
     */
    public function isDelivered(): bool
    {
        return $this->getStatus() === Constants::STATUS_DELIVERED;
    }

    /**
     * Check if the payment failed.
     */
    public function isFailed(): bool
    {
        return $this->getStatus() === Constants::STATUS_FAILED;
    }

    /**
     * Check if the payment was cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->getStatus() === Constants::STATUS_CANCELLED;
    }

    /**
     * Check if the payment was reversed.
     */
    public function isReversed(): bool
    {
        return $this->getStatus() === Constants::STATUS_REVERSED;
    }

    /**
     * Check if the payment is in a final state.
     */
    public function isFinal(): bool
    {
        return in_array($this->getStatus(), [
            Constants::STATUS_DELIVERED,
            Constants::STATUS_FAILED,
            Constants::STATUS_CANCELLED,
            Constants::STATUS_REVERSED,
        ], true);
    }

    /**
     * Check if this is a successful payment flow.
     */
    public function isSuccessful(): bool
    {
        return in_array($this->getStatus(), [
            Constants::STATUS_INITIATED,
            Constants::STATUS_PROCESSED,
            Constants::STATUS_GUARANTEED,
            Constants::STATUS_DELIVERED,
        ]);
    }

    /**
     * Get the event date as DateTime object.
     */
    public function getEventDateTime(): ?\DateTime
    {
        $dateString = $this->getEventDate();
        if (! $dateString) {
            return null;
        }

        $date = \DateTime::createFromFormat(\DateTime::ATOM, $dateString);
        if ($date === false) {
            $date = \DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $dateString);
        }

        return $date ?: null;
    }

    /**
     * Get the expiration date as DateTime object.
     */
    public function getExpirationDateTime(): ?\DateTime
    {
        $dateString = $this->getExpirationDate();
        if (! $dateString) {
            return null;
        }

        $date = \DateTime::createFromFormat(\DateTime::ATOM, $dateString);
        if ($date === false) {
            $date = \DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $dateString);
        }

        return $date ?: null;
    }

    /**
     * Check if the payment has expired.
     */
    public function isExpired(): bool
    {
        $expirationDate = $this->getExpirationDateTime();
        if (! $expirationDate) {
            return false;
        }

        return $expirationDate < new \DateTime;
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function stringValue(array $source, string $key): ?string
    {
        $value = $source[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function arrayValue(string $key): ?array
    {
        $data = $this->getData();
        $value = $data === null ? null : ($data[$key] ?? null);

        return is_array($value) ? ArrayHelper::stringKeys($value) : null;
    }

    /**
     * Get the raw callback data.
     */
    /**
     * @return array<string, mixed>
     */
    public function getRawData(): array
    {
        return $this->data;
    }

    /**
     * Convert to array format.
     */
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'event_type' => $this->getEventType(),
            'event_date' => $this->getEventDate(),
            'event_resource' => $this->getEventResource(),
            'payment_id' => $this->getPaymentId(),
            'status' => $this->getStatus(),
            'amount_from' => $this->getAmountFrom(),
            'currency_from' => $this->getCurrencyFrom(),
            'amount_to' => $this->getAmountTo(),
            'currency_to' => $this->getCurrencyTo(),
            'country' => $this->getCountry(),
            'external_reference' => $this->getExternalReference(),
            'is_final' => $this->isFinal(),
            'is_successful' => $this->isSuccessful(),
            'is_expired' => $this->isExpired(),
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
