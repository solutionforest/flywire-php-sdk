<?php

declare(strict_types=1);

namespace SolutionForest\Flywire;

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Services\Api\ApiClient;
use SolutionForest\Flywire\Services\Api\PaymentResponse;
use SolutionForest\Flywire\Services\Api\StatusResponse;
use SolutionForest\Flywire\Services\Auth\AuthService;
use SolutionForest\Flywire\Services\Callback\CallbackHandler;
use SolutionForest\Flywire\Services\Callback\CallbackPayload;
use SolutionForest\Flywire\Services\Checkout\CheckoutService;
use SolutionForest\Flywire\Support\ArrayHelper;

class Flywire
{
    private Config $config;

    private ?AuthService $authService = null;

    private ?CheckoutService $checkoutService = null;

    private ?ApiClient $apiClient = null;

    private ?CallbackHandler $callbackHandler = null;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config)
    {
        $this->config = new Config($config);

        // Initialize auth service if shared secret is provided
        $sharedSecret = $this->config->get('shared_secret');
        if (is_string($sharedSecret) && $sharedSecret !== '') {
            $this->authService = new AuthService($sharedSecret);
        }
    }

    /**
     * Get the checkout service.
     */
    public function checkout(): CheckoutService
    {
        if ($this->checkoutService === null) {
            $this->checkoutService = new CheckoutService(
                $this->config,
                null,
                $this->api()
            );
        }

        return $this->checkoutService;
    }

    /**
     * Get the API client.
     */
    public function api(): ApiClient
    {
        if ($this->apiClient === null) {
            $this->apiClient = new ApiClient(
                $this->config,
                $this->authService
            );
        }

        return $this->apiClient;
    }

    /**
     * Get the callback handler.
     */
    public function callbacks(): CallbackHandler
    {
        if ($this->callbackHandler === null) {
            $this->callbackHandler = new CallbackHandler(
                null,
                $this->authService
            );
        }

        return $this->callbackHandler;
    }

    /**
     * Get the configuration.
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * Get the auth service.
     */
    public function getAuthService(): ?AuthService
    {
        return $this->authService;
    }

    /**
     * Check if the SDK is configured for production.
     */
    public function isProduction(): bool
    {
        return $this->config->isProduction();
    }

    /**
     * Check if debug mode is enabled.
     */
    public function isDebug(): bool
    {
        return $this->config->isDebug();
    }

    /**
     * Create a quick checkout configuration.
     */
    /**
     * @param  array<string, mixed>  $paymentData
     */
    public function createQuickCheckout(array $paymentData, string $buttonText = 'Pay with Flywire'): string
    {
        return $this->checkout()->generateCheckoutHtml($paymentData, $buttonText);
    }

    /**
     * Create a payment via JSON API.
     */
    /**
     * @param  array<string, mixed>  $paymentData
     */
    public function createPayment(array $paymentData): PaymentResponse
    {
        return $this->api()->createPayment($paymentData);
    }

    /**
     * Get payment status.
     */
    public function getPaymentStatus(string $paymentId): StatusResponse
    {
        return $this->api()->getPaymentStatus($paymentId);
    }

    /**
     * Process a callback from Flywire.
     */
    public function processCallback(?string $rawPayload = null): CallbackPayload
    {
        if ($rawPayload !== null) {
            $payload = json_decode($rawPayload, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($payload)) {
                throw new \InvalidArgumentException('Invalid JSON payload');
            }

            return $this->callbacks()->validateAndParse(ArrayHelper::stringKeys($payload));
        }

        return $this->callbacks()->processGlobalCallback();
    }

    /**
     * Get SDK version.
     */
    public static function getVersion(): string
    {
        return '0.1.0';
    }

    /**
     * Get supported environments.
     */
    /**
     * @return list<string>
     */
    public static function getSupportedEnvironments(): array
    {
        return Config::VALID_ENVIRONMENTS;
    }

    /**
     * Get supported locales.
     */
    /**
     * @return list<string>
     */
    public static function getSupportedLocales(): array
    {
        return Config::VALID_LOCALES;
    }
}
