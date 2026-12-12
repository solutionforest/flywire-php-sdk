<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Exceptions\ApiException;
use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Services\Api\ApiClient;
use SolutionForest\Flywire\Services\Auth\AuthService;

/**
 * @param  array<int, Response|Throwable>  $responses
 * @param  array<int, array{request: RequestInterface, response: ResponseInterface, options: array<string, mixed>}>  $history
 */
function flywireMockedClient(array $responses, array &$history): Client
{
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($history));

    return new Client(['handler' => $stack]);
}

/**
 * @param  array<string, mixed>  $overrides
 *
 * @return array<string, mixed>
 */
function flywirePaymentData(array $overrides = []): array
{
    return array_merge([
        'provider' => 'provider_test',
        'payment_destination' => 'destination_test',
        'amount' => 75000,
        'country' => 'US',
        'sender_country' => 'US',
        'sender_first_name' => 'Jane',
        'sender_last_name' => 'Doe',
        'sender_email' => 'payer@example.com',
        'sender_address1' => '1 Main Street',
        'sender_city' => 'New York',
        'sender_state' => 'NY',
        'sender_zip' => '10001',
        'sender_phone' => '+14155550123',
        'callback_id' => 'order_123',
    ], $overrides);
}

function flywireApiClient(Client $client, ?string $sharedSecret = null): ApiClient
{
    return new ApiClient(
        new Config(['env' => 'demo']),
        $sharedSecret === null ? null : new AuthService($sharedSecret),
        $client
    );
}

test('creates a payment and parses the response', function () {
    $history = [];
    $client = flywireMockedClient([
        new Response(201, ['Content-Type' => 'application/json'], (string) json_encode([
            'url' => 'https://payment.flywire.com/orders/abc-123?token=tok_123',
        ])),
    ], $history);

    $response = flywireApiClient($client, 'TestSharedSecret00000000')
        ->createPayment(flywirePaymentData());

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->getStatusCode())->toBe(201)
        ->and($response->getUrl())->toBe('https://payment.flywire.com/orders/abc-123?token=tok_123')
        ->and($response->getPaymentId())->toBe('abc-123')
        ->and($response->getToken())->toBe('tok_123')
        ->and($history)->toHaveCount(1);

    $request = $history[0]['request'];
    $body = json_decode((string) $request->getBody(), true);

    expect($request->getMethod())->toBe('POST')
        ->and((string) $request->getUri())->toBe('https://gateway.demo.flywire.com/v1/transfers.json')
        ->and($request->hasHeader('X-Flywire-Digest'))->toBeTrue()
        ->and($body)->toBeArray()
        ->and($body['amount'])->toBe(75000)
        ->and($body['payment_destination'])->toBe('destination_test');
});

test('creates a tokenized session and returns the token', function () {
    $history = [];
    $client = flywireMockedClient([
        new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
            'token' => 'tok_test_123',
        ])),
    ], $history);

    $response = flywireApiClient($client, 'TestSharedSecret00000000')
        ->createTokenizedSession(flywirePaymentData(['recipient' => 'recipient_test']));

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->getToken())->toBe('tok_test_123')
        ->and($history)->toHaveCount(1);

    $request = $history[0]['request'];
    $body = json_decode((string) $request->getBody(), true);

    expect((string) $request->getUri())->toBe('https://gateway.demo.flywire.com/v1/embedded/session')
        ->and($body)->toBeArray()
        ->and($body['recipient']['id'])->toBe('recipient_test')
        ->and($body['items']['amount'])->toBe('75000');
});

test('parses reversed, failed and cancelled payment statuses', function (string $status) {
    $history = [];
    $client = flywireMockedClient([
        new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
            'payment_id' => 'PAY-123',
            'status' => $status,
            'amount_from' => '75000',
            'currency_from' => 'USD',
            'amount_to' => '70000',
            'currency_to' => 'EUR',
            'country' => 'US',
        ])),
    ], $history);

    $response = flywireApiClient($client)->getPaymentStatus('PAY-123');

    expect($response->isSuccessful())->toBeTrue()
        ->and($response->getStatus())->toBe($status)
        ->and($response->isFinal())->toBeTrue()
        ->and((string) $history[0]['request']->getUri())->toBe('https://gateway.demo.flywire.com/v1/payments/PAY-123.json');

    match ($status) {
        'reversed' => expect($response->isReversed())->toBeTrue(),
        'failed' => expect($response->isFailed())->toBeTrue(),
        'cancelled' => expect($response->isCancelled())->toBeTrue(),
    };
})->with(['reversed', 'failed', 'cancelled']);

test('maps a 422 response to a validation exception', function () {
    $history = [];
    $client = flywireMockedClient([
        new Response(422, ['Content-Type' => 'application/json'], (string) json_encode([
            'errors' => ['amount' => ['The amount is invalid.']],
        ])),
    ], $history);

    expect(fn () => flywireApiClient($client)->createPayment(flywirePaymentData()))
        ->toThrow(ValidationException::class, 'Validation Error');
});

test('maps a 401 response to an authentication exception', function () {
    $history = [];
    $client = flywireMockedClient([
        new Response(401, ['Content-Type' => 'application/json'], (string) json_encode([
            'errors' => 'Invalid signature',
        ])),
    ], $history);

    expect(fn () => flywireApiClient($client)->getPaymentStatus('PAY-123'))
        ->toThrow(AuthenticationException::class, 'Unauthorized');
});

test('maps a 500 response to an api exception with the status code', function () {
    $history = [];
    $client = flywireMockedClient([new Response(500, [], 'Upstream error')], $history);

    try {
        flywireApiClient($client)->getPaymentStatus('PAY-123');
        test()->fail('Expected an ApiException.');
    } catch (ApiException $e) {
        expect($e->getMessage())->toContain('API Error (500)')
            ->and($e->getCode())->toBe(500);
    }
});

test('reports a connection failure as an api exception', function () {
    $history = [];
    $client = flywireMockedClient([
        new ConnectException('Connection refused', new Request('GET', 'https://gateway.demo.flywire.com')),
    ], $history);

    expect(fn () => flywireApiClient($client)->getPaymentStatus('PAY-123'))
        ->toThrow(ApiException::class, 'Connection refused');
});
