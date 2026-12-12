<?php

declare(strict_types=1);

use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Flywire;
use SolutionForest\Flywire\Services\Auth\AuthService;

test('accepts a 24 character alphanumeric shared secret', function () {
    $service = new AuthService('TestSharedSecret00000000');

    expect($service->isAuthenticationEnabled())->toBeTrue()
        ->and($service->generateSignature('payload'))->not->toBeEmpty();
});

test('rejects a shared secret that is too short', function () {
    expect(fn () => new AuthService('TooShort000000000000000'))
        ->toThrow(AuthenticationException::class, 'exactly 24 characters');
});

test('rejects a shared secret that is too long', function () {
    expect(fn () => new AuthService('TestSharedSecret000000000000'))
        ->toThrow(AuthenticationException::class, 'exactly 24 characters');
});

test('rejects a shared secret with non alphanumeric characters', function () {
    expect(fn () => new AuthService('Test-Shared-Secret-0000!'))
        ->toThrow(AuthenticationException::class, 'alphanumeric');
});

test('the Flywire facade validates the configured shared secret', function () {
    expect(fn () => new Flywire(['shared_secret' => 'short']))
        ->toThrow(AuthenticationException::class);

    $flywire = new Flywire([
        'env' => 'demo',
        'shared_secret' => 'TestSharedSecret00000000',
    ]);

    expect($flywire->getAuthService())->not->toBeNull()
        ->and($flywire->getAuthService()?->isAuthenticationEnabled())->toBeTrue();
});
