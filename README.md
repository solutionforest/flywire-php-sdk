# Flywire PHP SDK

[![CI](https://github.com/solutionforest/flywire-php-sdk/actions/workflows/ci.yml/badge.svg)](https://github.com/solutionforest/flywire-php-sdk/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%5E8.2-blue.svg)](https://www.php.net/)

A framework-agnostic PHP SDK for [Flywire](https://www.flywire.com/) payments. It covers:

- embedding Flywire Checkout and tokenized sessions;
- creating payments and reading payment status through the JSON API;
- verifying and parsing signed Flywire callbacks.

The SDK has no framework dependency: it only requires PHP 8.2+ and Guzzle 7 or 8.

## Requirements

- PHP `^8.2`
- `ext-json`, `ext-openssl`
- `guzzlehttp/guzzle ^7 || ^8`

## Installation

```bash
composer require solution-forest/flywire-php-sdk
```

If the package is not on Packagist yet, add the VCS repository first:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/solutionforest/flywire-php-sdk" }
    ]
}
```

## Configuration

| Option | Description |
| --- | --- |
| `env` | `demo` (default) or `production`. |
| `recipient` | Your Flywire recipient code, used by Checkout. |
| `shared_secret` | 24 alphanumeric characters. Required for callbacks. Also enables outgoing request signing. |
| `locale` | Checkout locale, e.g. `en`, `ja`, `zh-CN`, `es-ES`, `fr-FR`. Defaults to `en`. |
| `timeout` | HTTP timeout in seconds. Defaults to `30`. |
| `debug` | Logs API requests when `true`. Defaults to `false`. |

Keep credentials out of source control. In Laravel, for example:

```dotenv
FLYWIRE_ENV=demo
FLYWIRE_RECIPIENT=YOUR_RECIPIENT_CODE
FLYWIRE_SHARED_SECRET=YOUR_24_CHARACTER_SHARED_SECRET
```

```php
<?php

use SolutionForest\Flywire\Flywire;

$flywire = new Flywire([
    'env' => $_ENV['FLYWIRE_ENV'],
    'recipient' => $_ENV['FLYWIRE_RECIPIENT'],
    'shared_secret' => $_ENV['FLYWIRE_SHARED_SECRET'],
]);
```

The shared secret must be exactly 24 alphanumeric characters. A wrong length or a non-alphanumeric value throws `SolutionForest\Flywire\Exceptions\AuthenticationException`.

## Checkout

### Embedded checkout

`createQuickCheckout()` validates the payment data and returns the script tag, button and render call:

```php
<?php

$html = $flywire->createQuickCheckout([
    'amount' => 150000, // minor units: 1,500.00
    'sender_country' => 'US',
    'sender_first_name' => 'John',
    'sender_last_name' => 'Doe',
    'sender_email' => 'john.doe@example.com',
    'sender_address1' => '123 Main Street',
    'sender_city' => 'New York',
    'sender_state' => 'NY',
    'sender_zip' => '10001',
    'sender_phone' => '+1234567890',
    'student_id' => 'STU123456',
    'callback_id' => 'invoice_12345',
    'callback_url' => 'https://your-app.example/webhooks/flywire',
    'callback_version' => 2,
    'return_url' => 'https://your-app.example/payment/success',
], 'Pay with Flywire');

echo $html;
```

### Letting the payer enter their details

Often the person paying is not the student (a parent, a sponsor), so you don't know the sender's details up front. Set `payer_fills_details` to `true` and Flywire Checkout collects them. The sender fields become optional; any you do pass are still validated. The flag is never sent to Flywire. `createPayment()` (server-side transfers) always requires the sender fields.

```php
$html = $flywire->createQuickCheckout([
    'amount' => 2800000,
    'payer_fills_details' => true,
    'student_id' => 'APP-2027-000123',
    'callback_id' => 'PAY-01H...',
    'callback_url' => 'https://your-app.example/webhooks/flywire',
    'callback_version' => 2,
    'return_url' => 'https://your-app.example/payment/done',
    'displayPayerInformation' => true,
]);
```

For finer control, use `Checkout` directly:

```php
use SolutionForest\Flywire\Checkout;

$checkout = new Checkout([
    'env' => 'demo',
    'recipient' => 'YOUR_RECIPIENT_CODE',
]);

$paymentConfig = $checkout->createPaymentConfig($paymentData);
$html = $checkout->generateCheckoutHtml($paymentConfig, 'Pay with Flywire');
```

### Tokenized session

Create a token server-side, then render Checkout with it:

```php
<?php

$token = $flywire->checkout()->createTokenizedSession([
    'recipient' => 'YOUR_RECIPIENT_CODE',
    'amount' => 120000,
    'sender_country' => 'CA',
    'sender_first_name' => 'John',
    'sender_last_name' => 'Doe',
    'sender_email' => 'john.doe@example.com',
    'sender_address1' => '789 Maple Street',
    'sender_city' => 'Toronto',
    'sender_state' => 'ON',
    'sender_zip' => 'M5V 3A1',
    'sender_phone' => '+14165550123',
    'student_id' => 'STU345678',
    'callback_id' => 'enrollment_456',
]);

$config = [
    'env' => 'demo',
    'locale' => 'en',
    'provider' => 'embed2.0',
    'token' => $token,
];
```

## Payments API

```php
<?php

use SolutionForest\Flywire\Exceptions\ApiException;
use SolutionForest\Flywire\Exceptions\ValidationException;

try {
    $payment = $flywire->createPayment([
        'provider' => 'YOUR_PROVIDER_CODE',
        'payment_destination' => 'YOUR_DESTINATION_CODE',
        'amount' => 75000,
        'country' => 'US',
        'sender_country' => 'US',
        'sender_first_name' => 'Jane',
        'sender_last_name' => 'Smith',
        'sender_email' => 'jane.smith@example.com',
        'sender_address1' => '456 Oak Avenue',
        'sender_city' => 'San Francisco',
        'sender_phone' => '+14155550123',
        'callback_id' => 'order_67890',
        'callback_url' => 'https://your-app.example/webhooks/flywire',
        'callback_version' => 2,
    ]);

    $url = $payment->getUrl();
    $paymentId = $payment->getPaymentId();

    $status = $flywire->getPaymentStatus($paymentId);
    $statusName = $status->getStatus();
} catch (ValidationException $e) {
    $errors = $e->getErrors();
} catch (ApiException $e) {
    $statusCode = $e->getCode();
}
```

`PaymentResponse` exposes `getUrl()`, `getPaymentId()`, `getToken()`, `isSuccessful()` and `getData()`. `StatusResponse` exposes the status helpers (`isInitiated()`, `isDelivered()`, `isFailed()`, `isCancelled()`, `isReversed()`, `isFinal()`).

## Handling callbacks

Flywire sends a base64-encoded HMAC-SHA256 digest of the **raw request body** in `X-Flywire-Digest`. Pass the original bytes to the SDK. Decoding and re-encoding JSON can change those bytes.

`processCallback()` checks the signature before parsing JSON. It throws `AuthenticationException` if the shared secret is missing or empty, or if the digest is missing, duplicated or invalid. Header names are case-insensitive. The SDK accepts a single digest as a string or a one-element list, including the format returned by Laravel and Symfony.

```php
<?php

use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;

try {
    // Read php://input and the request headers directly.
    $callback = $flywire->processCallback();

    $paymentId = $callback->getPaymentId();
    $status = $callback->getStatus();
    $externalReference = $callback->getExternalReference();
    $eventDate = $callback->getEventDate();
} catch (AuthenticationException $e) {
    http_response_code(401);
    exit;
} catch (ValidationException $e) {
    http_response_code(422);
    exit;
}

http_response_code(200);
```

If you already have the request body, call `$flywire->processCallback($rawBody, $headers)`. Passing the body alone now fails authentication. The lower-level handler retains its argument order, `$flywire->callbacks()->processCallback($headers, $rawBody)`. Reserve `validateAndParse()` for data you have already authenticated. It only checks the payload structure.

### Status mapping

| Status | Meaning | Suggested action |
| --- | --- | --- |
| `initiated` | The payment was created and waits for the payer. | Mark pending. |
| `processed` | Funds were captured and are being processed. | Mark processing. |
| `guaranteed` | Flywire guarantees the funds. | Safe to fulfil the order. |
| `delivered` | Funds were delivered to your account. | Mark complete. |
| `failed` | The payment failed. | Store `reason` / `reason_code`. |
| `cancelled` | The payment was cancelled. | Store `cancellation_reason`. |
| `reversed` | A settled payment was reversed. | Reverse the fulfilment and reconcile. |

### Duplicate and out-of-order events

Callbacks can be retried or arrive out of order. Treat `event_date` as the version of the payment state and ignore anything that is not newer than what you already stored. Do the comparison and the write in one transaction (or under a lock) so two concurrent deliveries cannot both win.

```php
use Illuminate\Support\Facades\DB;

$eventDate = $callback->getEventDateTime(); // ?DateTime

DB::transaction(function () use ($callback, $eventDate) {
    $payment = DB::table('payments')
        ->where('external_reference', $callback->getExternalReference())
        ->lockForUpdate()
        ->first();

    if ($payment !== null && $eventDate !== null && $eventDate <= new DateTimeImmutable($payment->last_event_date)) {
        return; // duplicate or stale event
    }

    DB::table('payments')
        ->where('external_reference', $callback->getExternalReference())
        ->update([
            'status' => $callback->getStatus(),
            'last_event_date' => $eventDate?->format(DATE_ATOM),
            'updated_at' => now(),
        ]);
});
```

## Laravel example

`routes/web.php`:

```php
use App\Http\Controllers\FlywireWebhookController;

Route::post('/webhooks/flywire', [FlywireWebhookController::class, 'handle']);
```

`app/Http/Controllers/FlywireWebhookController.php`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Flywire;

class FlywireWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $flywire = new Flywire([
            'env' => config('services.flywire.env'),
            'shared_secret' => config('services.flywire.shared_secret'),
        ]);

        try {
            $callback = $flywire->processCallback(
                $request->getContent(),
                $request->headers->all(),
            );
        } catch (AuthenticationException) {
            return response()->json(['error' => 'invalid signature'], 401);
        } catch (ValidationException $e) {
            return response()->json(['error' => 'invalid payload', 'details' => $e->getErrors()], 422);
        }

        // Persist the new state idempotently (see "Duplicate and out-of-order events").
        match ($callback->getStatus()) {
            'guaranteed' => $this->fulfilOrder($callback),
            'delivered' => $this->markCompleted($callback),
            'failed', 'cancelled', 'reversed' => $this->markNotPaid($callback),
            default => null,
        };

        return response()->json(['ok' => true]);
    }

    private function fulfilOrder($callback): void
    {
        // Fulfil the order exactly once.
    }

    private function markCompleted($callback): void
    {
        // Mark the payment as delivered.
    }

    private function markNotPaid($callback): void
    {
        // Handle failure, cancellation or reversal.
    }
}
```

## Testing and contributing

The test suite runs fully offline: HTTP calls are mocked with Guzzle's `MockHandler`, so no network access or Flywire credentials are required.

```bash
composer install
composer test        # Pest
composer analyse     # PHPStan level 10
composer cs:check    # Laravel Pint, check only
composer quality     # Pint + PHPStan + Pest
```

Bug reports and pull requests are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) first, and report security issues privately as described in [SECURITY.md](SECURITY.md). Changes are recorded in [CHANGELOG.md](CHANGELOG.md).

More runnable examples live in [`examples/`](examples).

## License

Released under the [MIT License](LICENSE).
