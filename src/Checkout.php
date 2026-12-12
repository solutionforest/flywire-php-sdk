<?php

declare(strict_types=1);

namespace SolutionForest\Flywire;

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Services\Checkout\CheckoutService;

/**
 * Simplified Checkout facade for easy integration.
 */
class Checkout
{
    private CheckoutService $checkoutService;

    private Config $config;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config)
    {
        $this->config = new Config($config);
        $this->checkoutService = new CheckoutService($this->config);
    }

    /**
     * Create a payment configuration array for Flywire Checkout.
     */
    /**
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    public function createPaymentConfig(array $data): array
    {
        return $this->checkoutService->createPaymentConfig($data);
    }

    /**
     * Render the Flywire checkout button HTML.
     */
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function renderButton(string $text, array $attributes = []): string
    {
        return $this->checkoutService->renderButton($text, $attributes);
    }

    /**
     * Get the Flywire checkout script URL.
     */
    public function getScriptUrl(): string
    {
        return $this->checkoutService->getScriptUrl();
    }

    /**
     * Generate a complete checkout HTML snippet.
     */
    /**
     * @param  array<string, mixed>  $paymentConfig
     * @param  array<string, mixed>  $buttonAttributes
     */
    public function generateCheckoutHtml(array $paymentConfig, string $buttonText = 'Pay with Flywire', array $buttonAttributes = []): string
    {
        return $this->checkoutService->generateCheckoutHtml($paymentConfig, $buttonText, $buttonAttributes);
    }

    /**
     * Validate sender information completeness.
     */
    /**
     * @param  array<string, mixed>  $data
     */
    public function validateSenderInfo(array $data): bool
    {
        return $this->checkoutService->validateSenderInfo($data);
    }

    /**
     * Get missing sender fields.
     */
    /**
     * @param  array<string, mixed>  $data
     *
     * @return array<string, string>
     */
    public function getMissingSenderFields(array $data): array
    {
        return $this->checkoutService->getMissingSenderFields($data);
    }

    /**
     * Create configuration for displaying payer information form.
     */
    /**
     * @param  array<string, mixed>  $knownData
     * @param  list<string>  $hiddenFields
     *
     * @return array<string, mixed>
     */
    public function createPayerInfoConfig(array $knownData = [], array $hiddenFields = []): array
    {
        return $this->checkoutService->createPayerInfoConfig($knownData, $hiddenFields);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTokenizedSession(array $data): string
    {
        return $this->checkoutService->createTokenizedSession($data);
    }

    /**
     * Get the underlying checkout service.
     */
    public function getService(): CheckoutService
    {
        return $this->checkoutService;
    }

    /**
     * Get the configuration.
     */
    public function getConfig(): Config
    {
        return $this->config;
    }
}
