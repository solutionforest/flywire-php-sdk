<?php

declare(strict_types=1);

use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Flywire;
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

test('the facade verifies the exact raw bytes before parsing', function () {
    $flywire = new Flywire(['shared_secret' => 'TestSharedSecret00000000']);
    $body = flywireCallbackBody();
    $digest = base64_encode(hash_hmac('sha256', $body, 'TestSharedSecret00000000', true));
    $headers = ['x-flywire-digest' => [$digest]];

    expect($flywire->processCallback($body, $headers)->getStatus())->toBe('delivered');
    expect(fn () => $flywire->processCallback($body))->toThrow(AuthenticationException::class);
    expect(fn () => $flywire->processCallback($body . ' ', $headers))->toThrow(AuthenticationException::class);
    expect(fn () => $flywire->processCallback('{', $headers))->toThrow(AuthenticationException::class);
});

test('callbacks require a configured shared secret', function (?string $secret) {
    $flywire = new Flywire(['shared_secret' => $secret]);
    $body = flywireCallbackBody();
    $headers = ['X-Flywire-Digest' => 'invalid'];

    expect(fn () => $flywire->processCallback($body, $headers))->toThrow(AuthenticationException::class, 'Shared secret');
    expect(fn () => $flywire->callbacks()->processCallback($headers, $body))->toThrow(AuthenticationException::class, 'Shared secret');
    expect(fn () => $flywire->callbacks()->validateSignature('invalid', $body))->toThrow(AuthenticationException::class, 'Shared secret');
})->with([null, '']);

test('an auth service without a secret cannot authenticate callbacks', function () {
    $auth = new AuthService;
    $handler = new CallbackHandler(null, $auth);
    $body = flywireCallbackBody();

    expect(fn () => $auth->validateCallbackAuthentication([], $body))->toThrow(AuthenticationException::class, 'Shared secret');
    expect(fn () => $handler->processCallback([], $body))->toThrow(AuthenticationException::class, 'Shared secret');
});

test('accepts digest headers from PHP and framework requests', function (string $name, bool $asList) {
    $body = flywireCallbackBody();
    $digest = base64_encode(hash_hmac('sha256', $body, 'TestSharedSecret00000000', true));
    $headers = [$name => $asList ? [$digest] : $digest];

    expect(flywireSignedHandler()->processCallback($headers, $body)->getStatus())->toBe('delivered');
})->with([
    ['X-FLYWIRE-DIGEST', false],
    ['HTTP_X_FLYWIRE_DIGEST', false],
    ['x-FlyWire-Digest', true],
]);

test('rejects malformed and ambiguous digest headers', function () {
    $body = flywireCallbackBody();
    $digest = base64_encode(hash_hmac('sha256', $body, 'TestSharedSecret00000000', true));

    foreach ([
        ['X-Flywire-Digest' => []],
        ['X-Flywire-Digest' => [null]],
        ['X-Flywire-Digest' => [$digest, 'invalid']],
        ['X-Flywire-Digest' => $digest, 'x-flywire-digest' => 'invalid'],
    ] as $headers) {
        expect(fn () => flywireSignedHandler()->processCallback($headers, $body))->toThrow(AuthenticationException::class);
    }
});
