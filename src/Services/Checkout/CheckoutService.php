<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Checkout;

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Core\Contracts\CheckoutInterface;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Services\Api\ApiClient;
use SolutionForest\Flywire\Validation\PaymentValidator;

class CheckoutService implements CheckoutInterface
{
    private Config $config;

    private PaymentValidator $validator;

    private ?ApiClient $apiClient;

    public function __construct(
        Config $config,
        ?PaymentValidator $validator = null,
        ?ApiClient $apiClient = null
    ) {
        $this->config = $config;
        $this->validator = $validator ?? new PaymentValidator;
        $this->apiClient = $apiClient;
    }

    /**
     * Create a payment configuration array for Flywire Checkout.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    public function createPaymentConfig(array $data): array
    {
        // Merge with default configuration
        $config = array_merge($this->getDefaultConfig(), $data);

        // Validate the configuration
        $validationResult = $this->validator->validateCheckoutConfig($config);
        if (! $validationResult->isValid()) {
            throw new ValidationException('Checkout configuration validation failed', $validationResult->getErrors());
        }

        return $this->formatConfigForCheckout($config);
    }

    /**
     * Render the Flywire checkout button HTML.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function renderButton(string $text, array $attributes = []): string
    {
        $defaultAttributes = [
            'id' => 'flywire-checkout-button',
            'type' => 'button',
            'class' => 'flywire-checkout-btn',
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $attributeString = $this->buildAttributeString($attributes);

        return "<button {$attributeString}>{$text}</button>";
    }

    /**
     * Get the Flywire checkout script URL.
     */
    public function getScriptUrl(): string
    {
        return $this->config->getCheckoutScriptUrl();
    }

    /**
     * Generate a complete checkout HTML snippet.
     *
     * @param  array<string, mixed>  $paymentConfig
     * @param  array<string, mixed>  $buttonAttributes
     */
    public function generateCheckoutHtml(array $paymentConfig, string $buttonText = 'Pay with Flywire', array $buttonAttributes = []): string
    {
        $config = $this->createPaymentConfig($paymentConfig);
        $configJson = json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        if ($configJson === false) {
            throw new ValidationException('Failed to encode checkout configuration as JSON');
        }

        $scriptUrl = $this->getScriptUrl();
        $button = $this->renderButton($buttonText, $buttonAttributes);
        $buttonId = $buttonAttributes['id'] ?? 'flywire-checkout-button';
        if (! is_string($buttonId)) {
            $buttonId = 'flywire-checkout-button';
        }

        return <<<HTML
<!-- Flywire Checkout Integration -->
<script src="{$scriptUrl}"></script>
{$button}
<script>
    var flywireConfig = {$configJson};
    flywire.Checkout.render(flywireConfig, "#{$buttonId}");
</script>
HTML;
    }

    /**
     * Create a tokenized session for secure checkout.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTokenizedSession(array $data): string
    {
        if ($this->apiClient === null) {
            throw new \LogicException('API client is required for tokenized sessions');
        }

        $tokenResponse = $this->apiClient->createTokenizedSession($data);

        if (! $tokenResponse->isSuccessful()) {
            throw new ValidationException('Failed to create tokenized session: ' . $tokenResponse->getFirstError());
        }

        $token = $tokenResponse->getToken();
        if ($token === null) {
            throw new ValidationException('No token received from tokenization API');
        }

        return $token;
    }

    /**
     * Create a checkout configuration using tokenization.
     */
    /**
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    public function createTokenizedConfig(array $data, string $buttonText = 'Pay with Flywire'): array
    {
        $token = $this->createTokenizedSession($data);

        return [
            'env' => $this->config->get('env'),
            'locale' => $data['locale'] ?? $this->config->get('locale'),
            'provider' => 'embed2.0',
            'token' => $token,
            'return_url' => $data['return_url'] ?? null,
        ];
    }

    /**
     * Get the default checkout configuration.
     */
    /**
     * @return array<string, mixed>
     */
    private function getDefaultConfig(): array
    {
        return [
            'env' => $this->config->get('env'),
            'locale' => $this->config->get('locale'),
            'provider' => 'embed2.0',
            'recipient' => $this->config->get('recipient'),
        ];
    }

    /**
     * Format configuration for checkout rendering.
     */
    /**
     * @param  array<string, mixed>  $config
     *
     * @return array<string, mixed>
     */
    private function formatConfigForCheckout(array $config): array
    {
        $checkoutConfig = [];

        // Core configuration
        $coreFields = [
            'env',
            'recipient',
            'locale',
            'provider',
            'token',
        ];

        foreach ($coreFields as $field) {
            if (isset($config[$field])) {
                $checkoutConfig[$field] = $config[$field];
            }
        }

        // Payment fields
        $paymentFields = [
            'amount',
            'sender_country',
            'sender_first_name',
            'sender_middle_name',
            'sender_last_name',
            'sender_address1',
            'sender_address2',
            'sender_city',
            'sender_state',
            'sender_zip',
            'sender_phone',
            'sender_email',
        ];

        foreach ($paymentFields as $field) {
            if (isset($config[$field])) {
                $checkoutConfig[$field] = $config[$field];
            }
        }

        // Student/Dynamic fields
        $studentFields = [
            'student_id',
            'student_first_name',
            'student_last_name',
            'student_email',
        ];

        foreach ($studentFields as $field) {
            if (isset($config[$field])) {
                $checkoutConfig[$field] = $config[$field];
            }
        }

        // Callback configuration
        $callbackFields = [
            'callback_id',
            'callback_version',
            'callback_url',
        ];

        foreach ($callbackFields as $field) {
            if (isset($config[$field])) {
                $checkoutConfig[$field] = $config[$field];
            }
        }

        // Optional fields
        $optionalFields = [
            'return_url',
            'displayPayerInformation',
            'hidden',
            'allow_to_edit_payer_information',
        ];

        foreach ($optionalFields as $field) {
            if (isset($config[$field])) {
                $checkoutConfig[$field] = $config[$field];
            }
        }

        return $checkoutConfig;
    }

    /**
     * Build HTML attribute string from array.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function buildAttributeString(array $attributes): string
    {
        $attributePairs = [];

        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            if ($value === true) {
                $attributePairs[] = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            } elseif (is_string($value) || is_int($value) || is_float($value)) {
                $escapedName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                $escapedValue = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
                $attributePairs[] = "{$escapedName}=\"{$escapedValue}\"";
            }
        }

        return implode(' ', $attributePairs);
    }

    /**
     * Validate sender information completeness.
     *
     * @param  array<string, mixed>  $data
     */
    public function validateSenderInfo(array $data): bool
    {
        $requiredFields = [
            'sender_first_name',
            'sender_last_name',
            'sender_email',
            'sender_address1',
            'sender_city',
            'sender_phone',
            'sender_country',
        ];

        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get missing sender fields.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, string>
     */
    public function getMissingSenderFields(array $data): array
    {
        $requiredFields = [
            'sender_first_name' => 'First Name',
            'sender_last_name' => 'Last Name',
            'sender_email' => 'Email',
            'sender_address1' => 'Address',
            'sender_city' => 'City',
            'sender_phone' => 'Phone',
            'sender_country' => 'Country',
        ];

        $missing = [];
        foreach ($requiredFields as $field => $label) {
            if (empty($data[$field])) {
                $missing[$field] = $label;
            }
        }

        return $missing;
    }

    /**
     * Create configuration for displaying payer information form.
     *
     * @param  array<string, mixed>  $knownData
     * @param  list<string>  $hiddenFields
     *
     * @return array<string, mixed>
     */
    public function createPayerInfoConfig(array $knownData = [], array $hiddenFields = []): array
    {
        $config = $this->getDefaultConfig();
        $config['displayPayerInformation'] = true;

        // Add known data
        foreach ($knownData as $field => $value) {
            if (! empty($value)) {
                $config[$field] = $value;
            }
        }

        // Add hidden fields
        if (! empty($hiddenFields)) {
            $config['hidden'] = implode(',', $hiddenFields);
        }

        return $config;
    }
}
