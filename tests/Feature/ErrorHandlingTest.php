<?php

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Flywire;
use SolutionForest\Flywire\Services\Callback\CallbackHandler;

test('should handle invalid callback payload structure', function () {
    $callbackHandler = new CallbackHandler;

    $invalidPayload = [
        'invalid_field' => 'value',
        'missing_required_fields' => true,
    ];

    expect(fn () => $callbackHandler->validateAndParse($invalidPayload))
        ->toThrow(ValidationException::class);
})->group('error', 'callback');

test('should handle malformed callback event types', function () {
    $callbackHandler = new CallbackHandler;

    $invalidPayload = [
        'event_type' => 'invalid_status',
        'event_date' => '2025-06-06T12:00:00Z',
        'event_resource' => Constants::EVENT_RESOURCE_PAYMENTS,
        'data' => [
            'payment_id' => 'PAY123',
            'status' => 'invalid_status',
            'amount_from' => '100.00',
            'currency_from' => 'USD',
            'amount_to' => '95.00',
            'currency_to' => 'EUR',
            'country' => 'US',
        ],
    ];

    expect(fn () => $callbackHandler->validateAndParse($invalidPayload))
        ->toThrow(ValidationException::class);
})->group('error', 'callback');

test('should handle invalid date formats in callbacks', function () {
    $callbackHandler = new CallbackHandler;

    $invalidPayload = [
        'event_type' => Constants::EVENT_TYPE_PROCESSED,
        'event_date' => 'not-a-valid-date',
        'event_resource' => Constants::EVENT_RESOURCE_PAYMENTS,
        'data' => [
            'payment_id' => 'PAY123',
            'status' => Constants::STATUS_PROCESSED,
            'amount_from' => '100.00',
            'currency_from' => 'USD',
            'amount_to' => '95.00',
            'currency_to' => 'EUR',
            'country' => 'US',
        ],
    ];

    expect(fn () => $callbackHandler->validateAndParse($invalidPayload))
        ->toThrow(ValidationException::class);
})->group('error', 'callback');

test('should handle checkout configuration with invalid amounts', function () {
    $config = [
        'env' => Config::ENV_DEMO,
        'provider' => 'embed2.0',
        'recipient' => 'TEST_RECIPIENT',
    ];

    $invalidPaymentData = [
        'amount' => -1000, // Negative amount
        'sender_country' => 'US',
        'sender_first_name' => 'John',
        'sender_last_name' => 'Doe',
        'sender_email' => 'john@test.com',
        'sender_address1' => '123 Main St',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
    ];

    $flywire = new Flywire($config);

    expect(fn () => $flywire->checkout()->createPaymentConfig($invalidPaymentData))
        ->toThrow(ValidationException::class);
})->group('error', 'checkout');

test('should handle checkout configuration with missing required fields', function () {
    $config = [
        'env' => Config::ENV_DEMO,
        'provider' => 'embed2.0',
        'recipient' => 'TEST_RECIPIENT',
    ];

    $incompletePaymentData = [
        'amount' => 1000,
        // Missing required sender information
        'sender_country' => 'US',
    ];

    $flywire = new Flywire($config);

    expect(fn () => $flywire->checkout()->createPaymentConfig($incompletePaymentData))
        ->toThrow(ValidationException::class);
})->group('error', 'checkout');

test('should handle invalid email formats in checkout', function () {
    $config = [
        'env' => Config::ENV_DEMO,
        'provider' => 'embed2.0',
        'recipient' => 'TEST_RECIPIENT',
    ];

    $invalidEmailData = [
        'amount' => 1000,
        'sender_country' => 'US',
        'sender_first_name' => 'John',
        'sender_last_name' => 'Doe',
        'sender_email' => 'not-an-email',
        'sender_address1' => '123 Main St',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
    ];

    $flywire = new Flywire($config);

    expect(fn () => $flywire->checkout()->createPaymentConfig($invalidEmailData))
        ->toThrow(ValidationException::class);
})->group('error', 'checkout');

test('should handle configuration with invalid environment', function () {
    $invalidConfig = [
        'env' => 'invalid_environment',
        'recipient' => 'TEST_RECIPIENT',
    ];

    expect(fn () => new Flywire($invalidConfig))
        ->toThrow(ValidationException::class);
})->group('error', 'configuration');

test('should handle shared secret validation errors', function () {
    $configWithInvalidSecret = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'shared_secret' => 'too_short', // Less than 24 characters
    ];

    expect(fn () => new Flywire($configWithInvalidSecret))
        ->toThrow(AuthenticationException::class);
})->group('error', 'authentication');

test('should handle shared secret with non-alphanumeric characters', function () {
    $configWithInvalidSecret = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'shared_secret' => 'abc123!@#$%^&*()_+[]{}|', // 24 chars but contains special characters
    ];

    expect(fn () => new Flywire($configWithInvalidSecret))
        ->toThrow(AuthenticationException::class);
})->group('error', 'authentication');

test('should handle callback with missing signature authentication', function () {
    $sharedSecret = 'TestSharedSecret00000000';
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
            'payment_id' => 'PAY123',
            'status' => Constants::STATUS_PROCESSED,
            'amount_from' => '100.00',
            'currency_from' => 'USD',
            'amount_to' => '95.00',
            'currency_to' => 'EUR',
            'country' => 'US',
        ],
    ];

    $rawPayload = json_encode($callbackData);
    $headersWithoutSignature = []; // Missing X-Flywire-Digest header

    expect(fn () => $callbackHandler->processCallback($headersWithoutSignature, $rawPayload))
        ->toThrow(AuthenticationException::class);
})->group('error', 'authentication');

test('should handle extremely large amounts gracefully', function () {
    $config = [
        'env' => Config::ENV_DEMO,
        'provider' => 'test_provider',
        'recipient' => 'test_recipient',
        'shared_secret' => 'TestSharedSecret00000000',
    ];

    $largeAmountData = [
        'amount' => Constants::MAX_AMOUNT + 1, // Amount exceeding max allowed
        'sender_country' => 'US',
        'sender_first_name' => 'John',
        'sender_last_name' => 'Doe',
        'sender_email' => 'john@test.com',
        'sender_address1' => '123 Main St',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
    ];

    $flywire = new Flywire($config);

    // Should throw validation exception for extremely large amounts
    expect(fn () => $flywire->checkout()->createPaymentConfig($largeAmountData))
        ->toThrow(ValidationException::class);
})->group('error', 'edge-cases');
