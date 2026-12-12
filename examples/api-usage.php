<?php

require_once __DIR__ . '/../vendor/autoload.php';

use SolutionForest\Flywire\Exceptions\ApiException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Flywire;
use SolutionForest\Flywire\Validation\PaymentValidator;

// JSON API usage example
$flywire = new Flywire([
    'env' => 'demo',
    'shared_secret' => 'YOUR_SHARED_SECRET_00000',
    'debug' => true,
]);

// Example 1: Create a payment via JSON API
echo "=== Creating Payment via JSON API ===\n";

$paymentData = [
    'provider' => 'YOUR_PROVIDER_CODE',
    'payment_destination' => 'YOUR_DESTINATION_CODE',
    'amount' => 75000, // $750.00 in cents
    'country' => 'US',
    'sender_email' => 'jane.smith@example.com',
    'sender_first_name' => 'Jane',
    'sender_last_name' => 'Smith',
    'sender_address1' => '456 Oak Avenue',
    'sender_city' => 'San Francisco',
    'sender_state' => 'CA',
    'sender_zip' => '94102',
    'sender_phone' => '+1415555012',
    'callback_id' => 'order_67890',
    'callback_url' => 'https://your-website.com/webhooks/flywire',
    'callback_version' => 2,
    'days_to_expire' => 30,
    'return_cta' => 'https://your-website.com/order/success',
    'dynamic_fields' => [
        'student_id' => 'STU789012',
        'student_first_name' => 'Jane',
        'student_last_name' => 'Smith',
        'student_email' => 'jane.smith@university.edu',
    ],
];

try {
    $response = $flywire->createPayment($paymentData);

    if ($response->isSuccessful()) {
        echo "✓ Payment created successfully!\n";
        echo 'Payment URL: ' . $response->getUrl() . "\n";
        echo 'Payment ID: ' . $response->getPaymentId() . "\n";
        echo 'Token: ' . $response->getToken() . "\n";

        // Store payment information
        $paymentId = $response->getPaymentId();
        $paymentUrl = $response->getUrl();

        // Example 2: Check payment status
        echo "\n=== Checking Payment Status ===\n";

        $statusResponse = $flywire->getPaymentStatus($paymentId);

        if ($statusResponse->isSuccessful()) {
            echo "✓ Payment status retrieved!\n";
            echo 'Status: ' . $statusResponse->getStatus() . "\n";
            echo 'Amount From: ' . $statusResponse->getAmountFrom() . ' ' . $statusResponse->getCurrencyFrom() . "\n";
            echo 'Amount To: ' . $statusResponse->getAmountTo() . ' ' . $statusResponse->getCurrencyTo() . "\n";
            echo 'Country: ' . $statusResponse->getCountry() . "\n";
            echo 'External Reference: ' . $statusResponse->getExternalReference() . "\n";

            if ($statusResponse->getExpirationDate()) {
                echo 'Expires: ' . $statusResponse->getExpirationDate() . "\n";
            }

            // Check payment state
            if ($statusResponse->isInitiated()) {
                echo "→ Payment is initiated (waiting for payer)\n";
            } elseif ($statusResponse->isProcessed()) {
                echo "→ Payment is being processed\n";
            } elseif ($statusResponse->isGuaranteed()) {
                echo "→ Payment is guaranteed (safe to fulfill)\n";
            } elseif ($statusResponse->isDelivered()) {
                echo "→ Payment is completed\n";
            } elseif ($statusResponse->isFailed()) {
                echo '→ Payment failed: ' . $statusResponse->getReason() . "\n";
            } elseif ($statusResponse->isCancelled()) {
                echo "→ Payment was cancelled\n";
            }
        } else {
            echo "✗ Failed to get payment status\n";
        }
    } else {
        echo "✗ Payment creation failed\n";
        if ($response->hasErrors()) {
            echo 'Errors: ' . $response->getErrors() . "\n";
        }
    }
} catch (ValidationException $e) {
    echo "✗ Validation Error:\n";
    foreach ($e->getErrors() as $field => $messages) {
        echo "  {$field}: " . implode(', ', $messages) . "\n";
    }
} catch (ApiException $e) {
    echo '✗ API Error: ' . $e->getMessage() . "\n";
    echo '  HTTP Status: ' . $e->getCode() . "\n";
} catch (Exception $e) {
    echo '✗ General Error: ' . $e->getMessage() . "\n";
}

// Example 3: Create tokenized session
echo "\n=== Creating Tokenized Session ===\n";

$tokenData = [
    'recipient' => 'YOUR_RECIPIENT_CODE',
    'sender_first_name' => 'John',
    'sender_last_name' => 'Doe',
    'sender_country' => 'CA',
    'sender_email' => 'john.doe@example.com',
    'sender_address1' => '789 Maple Street',
    'sender_city' => 'Toronto',
    'sender_state' => 'ON',
    'sender_zip' => 'M5V 3A1',
    'sender_phone' => '+14165550123',
    'amount' => 120000, // $1,200.00
    'student_id' => 'STU345678',
    'callback_id' => 'enrollment_456',
];

try {
    $tokenResponse = $flywire->api()->createTokenizedSession($tokenData);

    if ($tokenResponse->isSuccessful()) {
        echo "✓ Tokenized session created!\n";
        echo 'Token: ' . $tokenResponse->getToken() . "\n";

        // Create checkout configuration with token
        $checkoutConfig = [
            'env' => 'demo',
            'locale' => 'en',
            'provider' => 'embed2.0',
            'token' => $tokenResponse->getToken(),
            'return_url' => 'https://your-website.com/success',
        ];

        echo 'Checkout Config: ' . json_encode($checkoutConfig, JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "✗ Tokenization failed\n";
        if ($tokenResponse->hasErrors()) {
            echo 'Error: ' . $tokenResponse->getFirstError() . "\n";
        }
    }
} catch (Exception $e) {
    echo '✗ Tokenization Error: ' . $e->getMessage() . "\n";
}

// Example 4: Validate payment data before sending
echo "\n=== Validating Payment Data ===\n";

$invalidData = [
    'amount' => 'invalid_amount',
    'sender_country' => 'INVALID',
    'sender_email' => 'not-an-email',
    'sender_phone' => 'invalid-phone',
];

$validator = new PaymentValidator;
$validationResult = $validator->validate($invalidData);

if ($validationResult->isValid()) {
    echo "✓ Data is valid\n";
} else {
    echo "✗ Validation failed:\n";
    foreach ($validationResult->getErrors() as $field => $messages) {
        echo "  {$field}: " . implode(', ', $messages) . "\n";
    }
}

echo "\n=== Example Complete ===\n";
