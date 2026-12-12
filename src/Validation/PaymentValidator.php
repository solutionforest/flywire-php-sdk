<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Validation;

use SolutionForest\Flywire\Core\Constants;

class PaymentValidator extends AbstractValidator
{
    /** Sender fields that must be present unless the payer fills them in Checkout. */
    private const SENDER_FIELDS = [
        'sender_country',
        'sender_first_name',
        'sender_last_name',
        'sender_email',
        'sender_address1',
        'sender_city',
        'sender_phone',
    ];

    private bool $senderRequired = true;

    protected function performValidation(): void
    {
        // Required fields for payment configuration
        $this->validateRequired('amount');
        if ($this->senderRequired) {
            foreach (self::SENDER_FIELDS as $field) {
                $this->validateRequired($field);
            }
        }

        // Validate amount
        $this->validateAmount();

        // Validate country code
        $this->validateCountryCode('sender_country');

        // Validate email
        $this->validateEmail('sender_email');

        // Validate phone number
        $this->validatePhoneNumber('sender_phone');

        // Validate string lengths
        $this->validateStringLength('sender_first_name', 1, 255);
        // $this->validateStringLength('sender_middle_name', 1, 255);
        $this->validateStringLength('sender_last_name', 1, 255);
        $this->validateStringLength('sender_address1', 1, 255);
        $this->validateStringLength('sender_address2', 1, 255);
        $this->validateStringLength('sender_city', 1, 255);
        $this->validateStringLength('sender_state', 1, 255);
        $this->validateStringLength('sender_zip', 1, 20);

        // Validate optional fields
        $this->validateOptionalFields();

        // Validate callback configuration
        $this->validateCallbackConfiguration();

        // Validate return URL
        $this->validateUrl('return_url');
        $this->validateUrl('return_cta');

        // Validate days to expire
        $this->validateDaysToExpire();

        // Validate locale
        $this->validateInArray('locale', Constants::VALID_LOCALES);

        // Validate dynamic fields
        $this->validateDynamicFields();
    }

    private function validateAmount(): void
    {
        if (! isset($this->data['amount'])) {
            return;
        }

        // Amount must be numeric and positive
        if (! $this->validateNumeric('amount', 1, Constants::MAX_AMOUNT)) {
            return;
        }

        // Validate max_amount if provided
        $maxAmount = $this->data['max_amount'] ?? null;
        if ($maxAmount !== null) {
            $this->validateNumeric('max_amount', 1, Constants::MAX_AMOUNT);

            // max_amount should be greater than or equal to amount
            $amount = $this->data['amount'];
            if (is_numeric($amount) && is_numeric($maxAmount) && (int) $maxAmount < (int) $amount) {
                $this->addError('max_amount', 'The max_amount must be greater than or equal to amount.');
            }
        }
    }

    private function validateOptionalFields(): void
    {
        // Validate itemized allocations
        if (isset($this->data['items']) && is_array($this->data['items'])) {
            foreach ($this->data['items'] as $key => $value) {
                if (! is_numeric($value) || $value < 0) {
                    $this->addError("items.{$key}", 'Item amount must be a non-negative number.');
                }
            }
        }

        // Validate allow_to_edit_payer_information
        if (isset($this->data['allow_to_edit_payer_information'])) {
            if (! is_bool($this->data['allow_to_edit_payer_information'])) {
                $this->addError('allow_to_edit_payer_information', 'Must be a boolean value.');
            }
        }
    }

    private function validateCallbackConfiguration(): void
    {
        // If callback_url is provided, callback_version should be 2
        if (isset($this->data['callback_url'])) {
            $this->validateUrl('callback_url');

            if (! isset($this->data['callback_version']) || $this->data['callback_version'] != 2) {
                $this->addError('callback_version', 'Callback version must be 2 when callback_url is provided.');
            }
        }

        // Validate callback_version
        if (isset($this->data['callback_version'])) {
            if ($this->data['callback_version'] != 2) {
                $this->addError('callback_version', 'Only callback version 2 is supported.');
            }
        }

        // Validate callback_id length
        $this->validateStringLength('callback_id', 1, 255);
    }

    private function validateDaysToExpire(): void
    {
        if (isset($this->data['days_to_expire'])) {
            $this->validateNumeric(
                'days_to_expire',
                Constants::MIN_DAYS_TO_EXPIRE,
                Constants::MAX_DAYS_TO_EXPIRE
            );
        }
    }

    private function validateDynamicFields(): void
    {
        $dynamicFields = [
            'student_id',
            'student_first_name',
            'student_last_name',
            'student_email',
        ];

        foreach ($dynamicFields as $field) {
            if (isset($this->data[$field])) {
                $this->validateStringLength($field, 1, 255);

                if ($field === 'student_email') {
                    $this->validateEmail($field);
                }
            }
        }
    }

    /**
     * Validate checkout-specific configuration.
     */
    /**
     * @param  array<string, mixed>  $data
     */
    public function validateCheckoutConfig(array $data): ValidationResult
    {
        // Additional validation for checkout configuration
        $this->data = $data;
        $this->errors = [];

        // Required for checkout
        $this->validateRequired('env');
        $this->validateRequired('recipient');
        $this->validateRequired('provider');

        // Validate environment
        $this->validateInArray('env', ['demo', 'production']);

        // Validate provider
        if (isset($this->data['provider']) && $this->data['provider'] !== 'embed2.0') {
            $this->addError('provider', 'Provider must be "embed2.0" for checkout.');
        }

        // Validate recipient code format (typically 3 characters)
        if (isset($this->data['recipient'])) {
            $this->validateStringLength('recipient', 1, 50);
        }

        // Validate displayPayerInformation
        if (isset($this->data['displayPayerInformation'])) {
            if (! is_bool($this->data['displayPayerInformation'])) {
                $this->addError('displayPayerInformation', 'Must be a boolean value.');
            }
        }

        // Validate hidden fields
        if (isset($this->data['hidden'])) {
            if (! is_string($this->data['hidden'])) {
                $this->addError('hidden', 'Hidden fields must be a comma-separated string.');
            }
        }

        // Validate token (for tokenization)
        if (isset($this->data['token'])) {
            $this->validateStringLength('token', 1, 100);
        }

        // With `payer_fills_details`, Flywire Checkout collects the payer's
        // details, so sender fields are optional (but still checked when given).
        $this->senderRequired = ($this->data['payer_fills_details'] ?? false) !== true;

        try {
            // Perform base payment validation
            $this->performValidation();
        } finally {
            $this->senderRequired = true;
        }

        return new ValidationResult($this->errors);
    }
}
