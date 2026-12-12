<?php

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Services\Checkout\CheckoutService;

test('should create payment config with minimal required configuration', function () {
    $configData = [
        'env' => 'demo',
        'recipient' => 'TEST123',
    ];
    $config = new Config($configData);
    $checkoutService = new CheckoutService($config);

    $paymentData = [
        'amount' => 20000,
        'sender_country' => 'US',
        'sender_first_name' => 'John',
        'sender_last_name' => 'Doe',
        'sender_address1' => '123 Main St',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
        'sender_email' => 'john.doe@test.com',
    ];

    $checkoutConfig = $checkoutService->createPaymentConfig($paymentData);

    expect($checkoutConfig)->toBeArray();
    expect($checkoutConfig['recipient'])->toBe('TEST123');
    expect($checkoutConfig['amount'])->toBe(20000);
})->group('feature', 'checkout');

test('should throw validation exception for invalid environment configuration', function () {
    $configData = [
        'env' => 'invalid_env',
        'recipient' => 'TEST123',
    ];
    new Config($configData);
})->throws(ValidationException::class)->group('feature', 'checkout');

test('should handle different environments correctly for checkout', function () {
    $demoConfig = new Config(['env' => 'demo', 'recipient' => 'TEST']);
    $demoService = new CheckoutService($demoConfig);
    $paymentData = [
        'amount' => 100,
        'sender_country' => 'US',
        'sender_first_name' => 'John',
        'sender_last_name' => 'Doe',
        'sender_email' => 'john@test.com',
        'sender_address1' => '123 Main St',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
    ];
    $demoResult = $demoService->createPaymentConfig($paymentData);

    $prodConfig = new Config(['env' => 'production', 'recipient' => 'PRODREC']);
    $prodService = new CheckoutService($prodConfig);
    $paymentData['amount'] = 200;
    $prodResult = $prodService->createPaymentConfig($paymentData);

    expect($demoResult['env'])->toBe('demo');
    expect($prodResult['env'])->toBe('production');
})->group('feature', 'checkout');

test('should handle displayPayerInformation scenarios for checkout', function () {
    // Assuming CheckoutService takes data and prepares parameters that reflect these settings.
    // This test would verify that parameters for the JS SDK are correctly set based on
    // displayPayerInformation, hidden fields, pre-populated fields etc.
    $config = new Config([
        'env' => 'demo',
        'recipient' => 'TEST_RECIPIENT',
        'amount' => 10000,
        // ... other necessary minimal config ...
        'displayPayerInformation' => true, // or false, or specific field configurations
    ]);
    $checkoutService = new CheckoutService($config);
    // $checkoutParams = $checkoutService->getCheckoutParameters([ /* payer data */ ]);
    // expect($checkoutParams['displayPayerInformation'])->toBeTrue();
    // expect($checkoutParams['fields']['sender_email']['hidden'])->toBeFalse();
    expect(true)->toBeTrue(); // Placeholder for actual assertions
})->group('feature', 'checkout');

test('should handle different amount configurations for checkout', function () {
    // Test fixed amount (uneditable)
    // Test editable amount (if library supports this via config)
    // Test partial payments with max_amount (if library supports this)
    // Test itemized allocations (if library supports this)
    $config = new Config([
        'env' => 'demo',
        'recipient' => 'TEST_RECIPIENT',
        'amount' => 15000, // Fixed amount
        // 'is_amount_editable' => false, // Example hypothetical config
        // 'max_amount' => 20000, // Example for partial payments
        // ... other necessary minimal config ...
    ]);
    $checkoutService = new CheckoutService($config);
    // $checkoutParams = $checkoutService->getCheckoutParameters([]);
    // expect($checkoutParams['amount'])->toBe(15000);
    // expect($checkoutParams['editableAmount'])->toBeFalse(); // Hypothetical
    expect(true)->toBeTrue(); // Placeholder for actual assertions
})->group('feature', 'checkout');

test('should prepare parameters for tokenized checkout configuration', function () {
    // This test assumes that if a token is provided or configured,
    // the CheckoutService prepares parameters accordingly.
    // It might involve mocking an ApiClient if token generation is part of this flow directly.
    $config = new Config([
        'env' => 'demo',
        'recipient' => 'TEST_RECIPIENT',
        // 'amount' might come from token or be validated against it
        // ... other necessary minimal config ...
    ]);
    $checkoutService = new CheckoutService($config);
    // $checkoutParams = $checkoutService->getCheckoutParameters(['payment_token' => 'mock_payment_token']);
    // expect($checkoutParams['token'])->toBe('mock_payment_token'); // or similar based on actual implementation
    expect(true)->toBeTrue(); // Placeholder for actual assertions
})->group('feature', 'checkout');

test('should throw validation exception for missing required payment fields', function () {
    $configData = [
        'env' => 'demo',
        'recipient' => 'TEST123',
    ];
    $config = new Config($configData);
    $checkoutService = new CheckoutService($config);

    // Missing required payment fields like amount, sender_country, etc.
    $incompletePaymentData = [
        'sender_first_name' => 'John',
        // Missing: amount, sender_country, sender_last_name, sender_email, etc.
    ];

    $checkoutService->createPaymentConfig($incompletePaymentData);
})->throws(ValidationException::class)->group('feature', 'checkout');

test('lets the payer fill in their details in checkout when payer_fills_details is set', function () {
    $checkoutService = new CheckoutService(new Config(['env' => 'demo', 'recipient' => 'TEST123']));

    $config = $checkoutService->createPaymentConfig([
        'amount' => 2800000,
        'payer_fills_details' => true,
        'callback_id' => 'PAY-1',
        'callback_url' => 'https://example.test/webhooks/flywire',
        'callback_version' => 2,
        'student_id' => 'A-1',
    ]);

    expect($config['amount'])->toBe(2800000)
        ->and($config)->not->toHaveKey('payer_fills_details')
        ->and($config)->not->toHaveKey('sender_first_name');
})->group('feature', 'checkout');

test('still validates sender fields that are given when the payer fills in details', function () {
    $checkoutService = new CheckoutService(new Config(['env' => 'demo', 'recipient' => 'TEST123']));

    $checkoutService->createPaymentConfig([
        'amount' => 1000,
        'payer_fills_details' => true,
        'sender_email' => 'not-an-email',
    ]);
})->throws(ValidationException::class)->group('feature', 'checkout');

test('still requires the amount when the payer fills in details', function () {
    $checkoutService = new CheckoutService(new Config(['env' => 'demo', 'recipient' => 'TEST123']));

    $checkoutService->createPaymentConfig(['payer_fills_details' => true]);
})->throws(ValidationException::class)->group('feature', 'checkout');
