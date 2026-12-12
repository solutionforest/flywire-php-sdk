<?php

require_once __DIR__ . '/../vendor/autoload.php';

use SolutionForest\Flywire\Flywire;

// Basic checkout example
$flywire = new Flywire([
    'env' => 'demo',
    'recipient' => 'YOUR_RECIPIENT_CODE',
    'shared_secret' => 'YOUR_SHARED_SECRET_00000', // Optional
    'debug' => true,
]);

// Payment data
$paymentData = [
    'amount' => 150000, // $1,500.00 in cents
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
    'student_first_name' => 'John',
    'student_last_name' => 'Doe',
    'student_email' => 'john.doe@university.edu',
    'callback_id' => 'invoice_12345',
    'return_url' => 'https://your-website.com/payment/success',
    'locale' => 'en',
];

try {
    // Generate complete checkout HTML
    $checkoutHtml = $flywire->createQuickCheckout($paymentData, 'Pay Tuition Fee');

    echo "<!DOCTYPE html>\n";
    echo "<html>\n<head>\n<title>Flywire Payment</title>\n</head>\n<body>\n";
    echo "<h1>Complete Your Payment</h1>\n";
    echo $checkoutHtml;
    echo "\n</body>\n</html>";
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
