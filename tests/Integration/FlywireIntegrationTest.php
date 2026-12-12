<?php

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Flywire;
use SolutionForest\Flywire\Services\Callback\CallbackHandler;
use SolutionForest\Flywire\Services\Checkout\CheckoutService;

test('should create complete Flywire instance with checkout and callback services', function () {
    $config = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'env' => Config::ENV_DEMO,
        'amount_from' => '1000.00',
        'currency_from' => 'USD',
        'recipient' => [
            'id' => 'test_recipient_123',
        ],
    ];

    $flywire = new Flywire($config);

    expect($flywire)->toBeInstanceOf(Flywire::class);
    expect($flywire->checkout())->toBeInstanceOf(CheckoutService::class);
    expect($flywire->callbacks())->toBeInstanceOf(CallbackHandler::class);
})->group('integration', 'flywire');

test('should handle complete checkout flow with validation', function () {
    $config = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'env' => Config::ENV_DEMO,
        'provider' => 'embed2.0',
        'recipient' => 'TEST_RECIPIENT_456',
        'amount_from' => '1500.00',
        'currency_from' => 'USD',
        'currency_to' => 'EUR',
    ];

    $paymentData = [
        'amount' => 150000, // Amount in cents
        'sender_country' => 'US',
        'sender_first_name' => 'John',
        'sender_last_name' => 'Doe',
        'sender_email' => 'john.doe@example.com',
        'sender_address1' => '123 Main St',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
    ];

    $flywire = new Flywire($config);
    $checkoutService = $flywire->checkout();

    $paymentConfig = $checkoutService->createPaymentConfig($paymentData);

    expect($paymentConfig)->toBeArray();
    expect($paymentConfig['amount'])->toBe(150000);
    expect($paymentConfig['sender_email'])->toBe('john.doe@example.com');
    expect($paymentConfig['env'])->toBe(Config::ENV_DEMO);
})->group('integration', 'checkout');

test('should handle callback authentication and processing end-to-end', function () {
    $sharedSecret = 'TestSharedSecret00000000'; // 24 alphanumeric characters

    $config = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'shared_secret' => $sharedSecret,
    ];

    $flywire = new Flywire($config);
    $callbackHandler = $flywire->callbacks();

    $callbackData = [
        'event_type' => Constants::EVENT_TYPE_PROCESSED,
        'event_date' => '2025-06-06T15:30:00Z',
        'event_resource' => Constants::EVENT_RESOURCE_PAYMENTS,
        'data' => [
            'payment_id' => 'PAY987654321',
            'status' => Constants::STATUS_PROCESSED,
            'external_reference' => 'INTEGRATION_TEST_REF',
            'amount_from' => '2000.00',
            'currency_from' => 'USD',
            'amount_to' => '1850.00',
            'currency_to' => 'EUR',
            'country' => 'DE',
        ],
    ];

    $rawPayload = json_encode($callbackData);
    $signature = base64_encode(hash_hmac('sha256', $rawPayload, $sharedSecret, true));

    $headers = ['X-Flywire-Digest' => $signature];

    $result = $callbackHandler->processCallback($headers, $rawPayload);

    expect($result->getStatus())->toBe(Constants::STATUS_PROCESSED);
    expect($result->getExternalReference())->toBe('INTEGRATION_TEST_REF');
    expect($result->getData()['payment_id'])->toBe('PAY987654321');
})->group('integration', 'callback');

test('should handle multi-currency payment configurations', function () {
    $currencies = [
        ['from' => 'USD', 'to' => 'EUR'],
        ['from' => 'GBP', 'to' => 'USD'],
        ['from' => 'CAD', 'to' => 'EUR'],
        ['from' => 'AUD', 'to' => 'USD'],
    ];

    foreach ($currencies as $currency) {
        $config = [
            'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
            'env' => Config::ENV_DEMO,
            'provider' => 'embed2.0',
            'recipient' => 'MULTICURRENCY_TEST',
            'amount_from' => '1000.00',
            'currency_from' => $currency['from'],
            'currency_to' => $currency['to'],
        ];

        $paymentData = [
            'amount' => 100000, // 1000.00 in cents
            'sender_country' => 'US',
            'sender_first_name' => 'Test',
            'sender_last_name' => 'User',
            'sender_email' => 'test@example.com',
            'sender_address1' => '123 Test St',
            'sender_city' => 'Test City',
            'sender_phone' => '+1234567890',
        ];

        $flywire = new Flywire($config);
        $paymentConfig = $flywire->checkout()->createPaymentConfig($paymentData);

        expect($paymentConfig['amount'])->toBe(100000);
        expect($paymentConfig['env'])->toBe(Config::ENV_DEMO);
    }
})->group('integration', 'multicurrency');

test('should handle payment method variations', function () {
    $paymentMethods = [
        Constants::PAYMENT_METHOD_BANK_TRANSFER,
        Constants::PAYMENT_METHOD_ONLINE,
        Constants::PAYMENT_METHOD_CARD,
        Constants::PAYMENT_METHOD_DIRECT_DEBIT,
    ];

    foreach ($paymentMethods as $method) {
        $config = [
            'payment_method' => $method,
            'env' => Config::ENV_DEMO,
            'provider' => 'embed2.0',
            'recipient' => 'METHOD_TEST',
            'amount_from' => '500.00',
            'currency_from' => 'USD',
        ];

        $paymentData = [
            'amount' => 50000, // 500.00 in cents
            'sender_country' => 'US',
            'sender_first_name' => 'Test',
            'sender_last_name' => 'User',
            'sender_email' => 'test@example.com',
            'sender_address1' => '123 Test St',
            'sender_city' => 'Test City',
            'sender_phone' => '+1234567890',
        ];

        $flywire = new Flywire($config);
        $paymentConfig = $flywire->checkout()->createPaymentConfig($paymentData);

        expect($paymentConfig['amount'])->toBe(50000);
        expect($paymentConfig['env'])->toBe(Config::ENV_DEMO);
    }
})->group('integration', 'payment-methods');

test('should validate configuration consistency across services', function () {
    $config = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'env' => Config::ENV_PRODUCTION,
        'amount_from' => '3000.00',
        'currency_from' => 'USD',
        'recipient' => [
            'id' => 'production_recipient',
        ],
        'shared_secret' => 'TestSharedSecret00000000', // Exactly 24 alphanumeric characters
    ];

    $flywire = new Flywire($config);

    // Both services should use the same configuration from the main Flywire instance
    $mainConfig = $flywire->getConfig();

    expect($mainConfig->get('env'))->toBe(Config::ENV_PRODUCTION);
    expect($mainConfig->get('shared_secret'))->toBe('TestSharedSecret00000000');
    expect($flywire->isProduction())->toBeTrue();
})->group('integration', 'configuration');
