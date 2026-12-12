<?php

declare(strict_types=1);

use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Services\Auth\AuthService;
use SolutionForest\Flywire\Services\Callback\CallbackHandler;

function flywireCallbackBody(): string
{
    return (string) json_encode([
        'event_type' => 'delivered',
        'event_date' => '2025-06-06T14:00:00Z',
        'event_resource' => 'payments',
        'data' => [
            'payment_id' => 'PAY-123',
            'status' => 'delivered',
            'external_reference' => 'order_123',
            'amount_from' => '10000',
            'currency_from' => 'USD',
            'amount_to' => '9500',
            'currency_to' => 'EUR',
            'country' => 'US',
        ],
    ], JSON_PRETTY_PRINT);
}

function flywireSignedHandler(): CallbackHandler
{
    return new CallbackHandler(null, new AuthService('TestSharedSecret00000000'));
}

test('accepts a callback with a valid X-Flywire-Digest over the raw body', function () {
    $body = flywireCallbackBody();
    $signature = base64_encode(hash_hmac('sha256', $body, 'TestSharedSecret00000000', true));

    $payload = flywireSignedHandler()->processCallback(
        ['X-Flywire-Digest' => $signature],
        $body
    );

    expect($payload->getStatus())->toBe('delivered')
        ->and($payload->isDelivered())->toBeTrue()
        ->and($payload->getExternalReference())->toBe('order_123');
});

test('rejects a callback with a forged X-Flywire-Digest', function () {
    expect(fn () => flywireSignedHandler()->processCallback(
        ['X-Flywire-Digest' => base64_encode(hash_hmac('sha256', 'tampered', 'TestSharedSecret00000000', true))],
        flywireCallbackBody()
    ))->toThrow(AuthenticationException::class);
});

test('rejects a callback with a missing X-Flywire-Digest', function () {
    expect(fn () => flywireSignedHandler()->processCallback([], flywireCallbackBody()))
        ->toThrow(AuthenticationException::class, 'Missing X-Flywire-Digest header');
});
