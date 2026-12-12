<?php

namespace SolutionForest\Flywire\Core\Contracts;

use SolutionForest\Flywire\Services\Api\PaymentResponse;
use SolutionForest\Flywire\Services\Api\StatusResponse;

interface ApiClientInterface
{
    /**
     * Create a payment via the Flywire JSON API.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPayment(array $data): PaymentResponse;

    /**
     * Get the status of a payment by payment ID.
     */
    public function getPaymentStatus(string $paymentId): StatusResponse;
}
