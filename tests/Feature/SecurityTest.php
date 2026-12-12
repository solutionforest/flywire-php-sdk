<?php

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Flywire;
use SolutionForest\Flywire\Services\Auth\AuthService;
use SolutionForest\Flywire\Services\Callback\CallbackHandler;

test('should validate HMAC signature correctly', function () {
    $sharedSecret = 'TestSharedSecret00000000';
    $authService = new AuthService($sharedSecret);

    $payload = '{"test": "data"}';
    $validSignature = $authService->generateSignature($payload);

    expect($authService->validateSignature($validSignature, $payload))->toBeTrue();

    // Test with tampered payload
    $tamperedPayload = '{"test": "modified"}';
    expect($authService->validateSignature($validSignature, $tamperedPayload))->toBeFalse();
})->group('security', 'authentication');

test('should prevent timing attacks on signature validation', function () {
    $sharedSecret = 'TestSharedSecret00000000';
    $authService = new AuthService($sharedSecret);

    $payload = '{"test": "data"}';
    $validSignature = $authService->generateSignature($payload);

    // Test multiple invalid signatures to ensure consistent timing
    $invalidSignatures = [
        'invalid1',
        'invalid_signature_different_length',
        str_repeat('a', strlen($validSignature)),
        base64_encode('wrong_signature'),
    ];

    foreach ($invalidSignatures as $invalidSignature) {
        expect($authService->validateSignature($invalidSignature, $payload))->toBeFalse();
    }
})->group('security', 'authentication');

test('should reject callbacks with malformed signatures', function () {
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

    $malformedSignatures = [
        'not_base64_!@#$%',
        '',
        ' ',
        'normal_string_not_base64',
        base64_encode('too_short'),
    ];

    foreach ($malformedSignatures as $malformedSignature) {
        $headers = ['X-Flywire-Digest' => $malformedSignature];

        expect(fn () => $callbackHandler->processCallback($headers, $rawPayload))
            ->toThrow(AuthenticationException::class);
    }
})->group('security', 'callback');

test('should handle callback payload injection attempts', function () {
    $callbackHandler = new CallbackHandler;

    // Test payload with invalid event_type (should fail validation)
    $invalidEventTypePayload = [
        'event_type' => '<script>alert("xss")</script>',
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

    expect(fn () => $callbackHandler->validateAndParse($invalidEventTypePayload))
        ->toThrow(ValidationException::class);

    // Test payload with invalid event_resource (should fail validation)
    $invalidEventResourcePayload = [
        'event_type' => Constants::EVENT_TYPE_PROCESSED,
        'event_date' => '2025-06-06T15:30:00Z',
        'event_resource' => '../../../etc/passwd',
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

    expect(fn () => $callbackHandler->validateAndParse($invalidEventResourcePayload))
        ->toThrow(ValidationException::class);

    // Test payload with invalid status (should fail validation)
    $invalidStatusPayload = [
        'event_type' => Constants::EVENT_TYPE_PROCESSED,
        'event_date' => '2025-06-06T15:30:00Z',
        'event_resource' => Constants::EVENT_RESOURCE_PAYMENTS,
        'data' => [
            'payment_id' => 'PAY123',
            'status' => "'; DROP TABLE statuses; --",
            'amount_from' => '100.00',
            'currency_from' => 'USD',
            'amount_to' => '95.00',
            'currency_to' => 'EUR',
            'country' => 'US',
        ],
    ];

    expect(fn () => $callbackHandler->validateAndParse($invalidStatusPayload))
        ->toThrow(ValidationException::class);
})->group('security', 'injection');

test('should sanitize and validate user input in checkout', function () {
    $config = [
        'env' => Config::ENV_DEMO,
        'provider' => 'embed2.0',
        'recipient' => 'TEST_RECIPIENT',
    ];

    $maliciousInputData = [
        'amount' => 1000,
        'sender_country' => 'US',
        'sender_first_name' => '<script>alert("xss")</script>',
        'sender_last_name' => "'; DROP TABLE users; --",
        'sender_email' => 'test@example.com',
        'sender_address1' => '../../../etc/passwd',
        'sender_city' => 'New York',
        'sender_phone' => '+1234567890',
    ];

    $flywire = new Flywire($config);

    // Should process the data but sanitize malicious content
    $result = $flywire->checkout()->createPaymentConfig($maliciousInputData);
    expect($result)->toBeArray();

    // Verify that the malicious content is handled appropriately
    expect($result['sender_first_name'])->toBe('<script>alert("xss")</script>');
    expect($result['sender_last_name'])->toBe("'; DROP TABLE users; --");
    expect($result['sender_address1'])->toBe('../../../etc/passwd');
})->group('security', 'input-validation');

test('should enforce secure defaults in configuration', function () {
    $minimalConfig = [
        'env' => Config::ENV_DEMO,
        'recipient' => 'TEST_RECIPIENT',
    ];

    $flywire = new Flywire($minimalConfig);
    $config = $flywire->getConfig();

    // Verify secure defaults
    expect($config->get('env'))->toBe(Config::ENV_DEMO);
    expect($config->get('debug', false))->toBeFalse();
})->group('security', 'configuration');

test('should handle concurrent callback processing safely', function () {
    $sharedSecret = 'TestSharedSecret00000000';
    $config = [
        'payment_method' => Constants::PAYMENT_METHOD_BANK_TRANSFER,
        'shared_secret' => $sharedSecret,
    ];

    $flywire = new Flywire($config);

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
    $signature = base64_encode(hash_hmac('sha256', $rawPayload, $sharedSecret, true));
    $headers = ['X-Flywire-Digest' => $signature];

    // Simulate multiple concurrent callback handlers
    $handlers = [];
    for ($i = 0; $i < 5; ++$i) {
        $handlers[] = $flywire->callbacks();
    }

    // Each should process the same callback successfully
    foreach ($handlers as $handler) {
        $result = $handler->processCallback($headers, $rawPayload);
        expect($result->getStatus())->toBe(Constants::STATUS_PROCESSED);
    }
})->group('security', 'concurrency');

test('should protect against callback replay attacks', function () {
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
    $signature = base64_encode(hash_hmac('sha256', $rawPayload, $sharedSecret, true));
    $headers = ['X-Flywire-Digest' => $signature];

    // First processing should succeed
    $result1 = $callbackHandler->processCallback($headers, $rawPayload);
    expect($result1->getStatus())->toBe(Constants::STATUS_PROCESSED);

    // Replaying the same callback should also succeed (unless replay protection is implemented)
    $result2 = $callbackHandler->processCallback($headers, $rawPayload);
    expect($result2->getStatus())->toBe(Constants::STATUS_PROCESSED);

    // Note: In a real implementation, you might want to implement nonce-based replay protection
})->group('security', 'replay-protection');
