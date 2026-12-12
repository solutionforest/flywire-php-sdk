<?php

namespace SolutionForest\Flywire\Core\Contracts;

use SolutionForest\Flywire\Services\Callback\CallbackPayload;

interface CallbackHandlerInterface
{
    /**
     * Validate and parse a Flywire callback payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function validateAndParse(array $payload): CallbackPayload;

    /**
     * Validate the callback signature.
     */
    public function validateSignature(string $signature, string $payload): bool;
}
