<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Validation;

use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Support\ArrayHelper;

class CallbackValidator extends AbstractValidator
{
    protected function performValidation(): void
    {
        // Required callback fields
        $this->validateRequired('event_type');
        $this->validateRequired('event_date');
        $this->validateRequired('event_resource');
        $this->validateRequired('data');

        // Validate event type
        $this->validateInArray('event_type', Constants::VALID_EVENT_TYPES);

        // Validate event resource
        $this->validateInArray('event_resource', Constants::VALID_EVENT_RESOURCES);

        // Validate event date (ISO 8601 format)
        $this->validateEventDate();

        // Validate data object
        $this->validateDataObject();
    }

    private function validateEventDate(): void
    {
        $dateString = $this->data['event_date'] ?? null;

        if (! is_string($dateString)) {
            return;
        }

        if (! $this->isValidIso8601($dateString)) {
            $this->addError('event_date', 'The event_date must be in ISO 8601 format (e.g., 2022-02-02T23:09:42Z).');
        }
    }

    private function isValidIso8601(string $value): bool
    {
        if (\DateTime::createFromFormat(\DateTime::ATOM, $value) !== false) {
            return true;
        }

        return \DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $value) !== false;
    }

    private function validateDataObject(): void
    {
        $data = $this->data['data'] ?? null;

        if (! is_array($data)) {
            $this->addError('data', 'The data field must be an object.');

            return;
        }

        $data = ArrayHelper::stringKeys($data);

        // Required data fields
        $requiredFields = [
            'payment_id',
            'amount_from',
            'currency_from',
            'amount_to',
            'currency_to',
            'status',
            'country',
        ];

        foreach ($requiredFields as $field) {
            if (! isset($data[$field]) || $data[$field] === '') {
                $this->addError("data.{$field}", "The data.{$field} field is required.");
            }
        }

        // Validate specific data fields
        $this->validateDataFields($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateDataFields(array $data): void
    {
        // Validate payment_id format
        $paymentId = $data['payment_id'] ?? null;
        if (is_string($paymentId) && (strlen($paymentId) < 1 || strlen($paymentId) > 50)) {
            $this->addError('data.payment_id', 'The payment_id must be between 1 and 50 characters.');
        }

        // Validate amounts
        foreach (['amount_from', 'amount_to'] as $amountField) {
            $amount = $data[$amountField] ?? null;
            if ($amount !== null && (! is_numeric($amount) || $amount < 0)) {
                $this->addError("data.{$amountField}", "The {$amountField} must be a non-negative number.");
            }
        }

        // Validate currency codes (ISO 4217)
        $this->validateCurrencyCode($data, 'currency_from');
        $this->validateCurrencyCode($data, 'currency_to');

        // Validate status
        $status = $data['status'] ?? null;
        if ($status !== null && ! in_array($status, Constants::VALID_STATUSES, true)) {
            $validStatuses = implode(', ', Constants::VALID_STATUSES);
            $this->addError('data.status', "The status must be one of: {$validStatuses}.");
        }

        // Validate country code
        $country = $data['country'] ?? null;
        if (is_string($country)) {
            $countryCode = strtoupper($country);
            if (strlen($countryCode) !== 2 || ! ctype_alpha($countryCode)) {
                $this->addError('data.country', 'The country must be a valid ISO Alpha-2 country code.');
            }
        }

        // Validate expiration_date if present
        $expirationDate = $data['expiration_date'] ?? null;
        if (is_string($expirationDate) && ! $this->isValidIso8601($expirationDate)) {
            $this->addError('data.expiration_date', 'The expiration_date must be in ISO 8601 format.');
        }

        // Validate external_reference
        $externalReference = $data['external_reference'] ?? null;
        if (is_string($externalReference) && (strlen($externalReference) < 1 || strlen($externalReference) > 255)) {
            $this->addError('data.external_reference', 'The external_reference must be between 1 and 255 characters.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateCurrencyCode(array $data, string $field): void
    {
        $currency = $data[$field] ?? null;

        if (! is_string($currency)) {
            return;
        }

        $code = strtoupper($currency);
        if (strlen($code) !== 3 || ! ctype_alpha($code)) {
            $this->addError("data.{$field}", "The {$field} must be a valid ISO 4217 currency code.");
        }
    }
}
