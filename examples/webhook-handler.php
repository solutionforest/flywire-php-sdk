<?php

require_once __DIR__ . '/../vendor/autoload.php';

use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Flywire;

// Webhook handler example
$flywire = new Flywire([
    'env' => 'demo',
    'shared_secret' => 'YOUR_SHARED_SECRET_00000', // Required for webhook authentication
    'debug' => true,
]);

// Set response headers
header('Content-Type: application/json');

try {
    // Process the incoming webhook
    $callback = $flywire->processCallback();

    // Log the callback for debugging
    error_log('Flywire Callback received: ' . $callback->toJson());

    // Extract callback information
    $paymentId = $callback->getPaymentId();
    $status = $callback->getStatus();
    $externalReference = $callback->getExternalReference();
    $amount = $callback->getAmountTo();
    $currency = $callback->getCurrencyTo();

    // Handle different payment statuses
    switch ($status) {
        case 'initiated':
            // Payment was created - update your database
            updatePaymentStatus($externalReference, 'pending');
            logEvent("Payment {$paymentId} initiated for reference {$externalReference}");
            break;

        case 'processed':
            // Funds were captured - payment is being processed
            updatePaymentStatus($externalReference, 'processing');
            logEvent("Payment {$paymentId} processed for reference {$externalReference}");
            break;

        case 'guaranteed':
            // Payment is guaranteed by Flywire - safe to deliver goods/services
            updatePaymentStatus($externalReference, 'guaranteed');
            fulfillOrder($externalReference);
            logEvent("Payment {$paymentId} guaranteed for reference {$externalReference}");
            break;

        case 'delivered':
            // Funds were delivered to your account - payment complete
            updatePaymentStatus($externalReference, 'completed');
            sendConfirmationEmail($externalReference);
            logEvent("Payment {$paymentId} delivered for reference {$externalReference}");
            break;

        case 'failed':
            // Payment failed - handle failure
            $reason = $callback->getReason();
            updatePaymentStatus($externalReference, 'failed', $reason);
            sendFailureNotification($externalReference, $reason);
            logEvent("Payment {$paymentId} failed for reference {$externalReference}: {$reason}");
            break;

        case 'cancelled':
            // Payment was cancelled
            $reason = $callback->getCancellationReason();
            updatePaymentStatus($externalReference, 'cancelled', $reason);
            logEvent("Payment {$paymentId} cancelled for reference {$externalReference}: {$reason}");
            break;

        default:
            // Unknown status
            logEvent("Unknown payment status '{$status}' for payment {$paymentId}");
            break;
    }

    // Respond with success
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Callback processed successfully',
        'payment_id' => $paymentId,
        'status' => $status,
    ]);
} catch (AuthenticationException $e) {
    // Authentication failed
    error_log('Webhook authentication failed: ' . $e->getMessage());
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Authentication failed',
    ]);
} catch (ValidationException $e) {
    // Invalid callback payload
    error_log('Invalid webhook payload: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Invalid payload',
        'details' => $e->getErrors(),
    ]);
} catch (Exception $e) {
    // General error
    error_log('Webhook processing error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
    ]);
}

// Helper functions (implement these according to your business logic)
function updatePaymentStatus($reference, $status, $reason = null)
{
    // Update your database with the new payment status
    // Example: Payment::where('reference', $reference)->update(['status' => $status, 'failure_reason' => $reason]);
    error_log("Updating payment status for {$reference}: {$status}");
}

function fulfillOrder($reference)
{
    // Deliver goods or services for guaranteed payments
    // Example: Order::where('reference', $reference)->update(['fulfilled' => true]);
    error_log("Fulfilling order for reference: {$reference}");
}

function sendConfirmationEmail($reference)
{
    // Send payment confirmation email to customer
    // Example: Mail::send('payment.confirmed', ['reference' => $reference]);
    error_log("Sending confirmation email for reference: {$reference}");
}

function sendFailureNotification($reference, $reason)
{
    // Notify customer of payment failure
    // Example: Mail::send('payment.failed', ['reference' => $reference, 'reason' => $reason]);
    error_log("Sending failure notification for {$reference}: {$reason}");
}

function logEvent($message)
{
    // Log important events for monitoring
    error_log("Flywire Event: {$message}");
}
