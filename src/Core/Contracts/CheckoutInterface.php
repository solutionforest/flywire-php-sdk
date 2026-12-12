<?php

namespace SolutionForest\Flywire\Core\Contracts;

interface CheckoutInterface
{
    /**
     * Create a payment configuration array for Flywire Checkout.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    public function createPaymentConfig(array $data): array;

    /**
     * Render the Flywire checkout button HTML.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function renderButton(string $text, array $attributes = []): string;

    /**
     * Get the Flywire checkout script URL.
     */
    public function getScriptUrl(): string;
}
