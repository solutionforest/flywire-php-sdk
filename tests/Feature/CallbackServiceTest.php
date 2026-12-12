<?php

use SolutionForest\Flywire\Services\Auth\AuthService;
use SolutionForest\Flywire\Services\Callback\CallbackHandler;
use SolutionForest\Flywire\Services\Callback\CallbackPayload;

test('should handle callback status flow for initiated status', function () {
    $callbackHandler = new CallbackHandler;

    $callbackData = [
        'event_type' => 'initiated',
        'event_date' => '2025-06-06T12:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'initiated',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
        ],
    ];

    $callbackPayload = new CallbackPayload($callbackData);
    expect($callbackPayload->getStatus())->toBe('initiated');
    expect($callbackPayload->getExternalReference())->toBe('TEST_REF_123');
})->group('feature', 'callback');

test('should handle callback status flow for processed status', function () {
    $callbackHandler = new CallbackHandler;

    $callbackData = [
        'event_type' => 'processed',
        'event_date' => '2025-06-06T12:30:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'processed',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
        ],
    ];

    $callbackPayload = new CallbackPayload($callbackData);
    expect($callbackPayload->getStatus())->toBe('processed');
    expect($callbackPayload->getEventDate())->toBe('2025-06-06T12:30:00Z');
})->group('feature', 'callback');

test('should handle callback status flow for guaranteed status', function () {
    $callbackHandler = new CallbackHandler;

    $callbackData = [
        'event_type' => 'guaranteed',
        'event_date' => '2025-06-06T13:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'guaranteed',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
        ],
    ];

    $callbackPayload = new CallbackPayload($callbackData);
    expect($callbackPayload->getStatus())->toBe('guaranteed');
    expect($callbackPayload->getEventType())->toBe('guaranteed');
})->group('feature', 'callback');

test('should handle callback status flow for delivered status', function () {
    $callbackHandler = new CallbackHandler;

    $callbackData = [
        'event_type' => 'delivered',
        'event_date' => '2025-06-06T14:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'delivered',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
        ],
    ];

    $callbackPayload = new CallbackPayload($callbackData);
    expect($callbackPayload->getStatus())->toBe('delivered');
    expect($callbackPayload->getEventResource())->toBe('payments');
})->group('feature', 'callback');

test('should handle callback status flow for failed status with reason codes', function () {
    $callbackHandler = new CallbackHandler;

    $callbackData = [
        'event_type' => 'failed',
        'event_date' => '2025-06-06T12:15:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'failed',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
            'reason' => 'insufficient_funds',
            'reason_code' => 'F001',
        ],
    ];

    $callbackPayload = new CallbackPayload($callbackData);
    expect($callbackPayload->getStatus())->toBe('failed');
    expect($callbackPayload->getReason())->toBe('insufficient_funds');
    expect($callbackPayload->getReasonCode())->toBe('F001');
})->group('feature', 'callback');

test('should handle callback status flow for cancelled status', function () {
    $callbackHandler = new CallbackHandler;

    $callbackData = [
        'event_type' => 'cancelled',
        'event_date' => '2025-06-06T12:10:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'cancelled',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
            'cancellation_reason' => 'user_cancelled',
        ],
    ];

    $callbackPayload = new CallbackPayload($callbackData);
    expect($callbackPayload->getStatus())->toBe('cancelled');
    expect($callbackPayload->getCancellationReason())->toBe('user_cancelled');
})->group('feature', 'callback');

test('should authenticate callbacks with signature validation', function () {
    $secret = 'TestSharedSecret00000000'; // Exactly 24 alphanumeric characters
    $authService = new AuthService($secret);
    $callbackHandler = new CallbackHandler(null, $authService);

    $callbackData = [
        'event_type' => 'processed',
        'event_date' => '2025-06-06T12:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'processed',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
        ],
    ];

    $payload = json_encode($callbackData);
    $expectedSignature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

    $isValid = $callbackHandler->validateSignature($expectedSignature, $payload);
    expect($isValid)->toBeTrue();
})->group('feature', 'callback');

test('should reject callbacks with invalid signature', function () {
    $secret = 'TestSharedSecret00000000'; // Exactly 24 alphanumeric characters
    $authService = new AuthService($secret);
    $callbackHandler = new CallbackHandler(null, $authService);

    $callbackData = [
        'event_type' => 'processed',
        'event_date' => '2025-06-06T12:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'status' => 'processed',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
        ],
    ];

    $payload = json_encode($callbackData);
    $invalidSignature = 'invalid_signature';

    $isValid = $callbackHandler->validateSignature($invalidSignature, $payload);
    expect($isValid)->toBeFalse();
})->group('feature', 'callback');

test('should validate and parse callback payload correctly', function () {
    $callbackHandler = new CallbackHandler;

    $validCallbackData = [
        'event_type' => 'processed',
        'event_date' => '2025-06-06T12:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'payment_id' => 'PAY123456789',
            'status' => 'processed',
            'external_reference' => 'TEST_REF_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
            'amount_to' => '9500',
            'currency_to' => 'EUR',
            'country' => 'US',
        ],
    ];

    $callbackPayload = $callbackHandler->validateAndParse($validCallbackData);

    expect($callbackPayload)->toBeInstanceOf(CallbackPayload::class);
    expect($callbackPayload->getStatus())->toBe('processed');
    expect($callbackPayload->getExternalReference())->toBe('TEST_REF_123');
})->group('feature', 'callback');
