<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Auth;

use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Exceptions\AuthenticationException;

class AuthService
{
    private ?string $sharedSecret;

    public function __construct(?string $sharedSecret = null)
    {
        $this->sharedSecret = $sharedSecret;

        if ($sharedSecret !== null) {
            $this->validateSharedSecret($sharedSecret);
        }
    }

    /**
     * Generate HMAC signature for the given payload.
     */
    public function generateSignature(string $payload): string
    {
        if ($this->sharedSecret === null) {
            throw new AuthenticationException('Shared secret is required for authentication');
        }

        $hmac = hash_hmac('sha256', $payload, $this->sharedSecret, true);

        return base64_encode($hmac);
    }

    /**
     * Validate HMAC signature against the given payload.
     */
    public function validateSignature(string $signature, string $payload): bool
    {
        if ($this->sharedSecret === null) {
            throw new AuthenticationException('Shared secret is required for authentication');
        }

        $expectedSignature = $this->generateSignature($payload);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Generate authentication headers for API requests.
     */
    /**
     * @return array<string, string>
     */
    public function getAuthHeaders(string $payload): array
    {
        if ($this->sharedSecret === null) {
            return [];
        }

        return [
            Constants::HEADER_FLYWIRE_DIGEST => $this->generateSignature($payload),
        ];
    }

    /**
     * Validate callback authentication.
     */
    /**
     * @param  array<string, mixed>  $headers
     */
    public function validateCallbackAuthentication(array $headers, string $payload): bool
    {
        if ($this->sharedSecret === null) {
            return true; // Skip validation if no shared secret configured
        }

        $digestHeader = $this->extractDigestHeader($headers);
        if ($digestHeader === null) {
            throw new AuthenticationException('Missing X-Flywire-Digest header');
        }

        return $this->validateSignature($digestHeader, $payload);
    }

    /**
     * Extract the digest header from request headers.
     */
    /**
     * @param  array<string, mixed>  $headers
     */
    private function extractDigestHeader(array $headers): ?string
    {
        // Try different header name variations
        $possibleHeaders = [
            'X-Flywire-Digest',
            'HTTP_X_FLYWIRE_DIGEST',
            'x-flywire-digest',
        ];

        foreach ($possibleHeaders as $headerName) {
            $value = $headers[$headerName] ?? null;
            if (is_string($value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * Validate shared secret format.
     */
    private function validateSharedSecret(string $sharedSecret): void
    {
        if (strlen($sharedSecret) !== Constants::SHARED_SECRET_LENGTH) {
            throw new AuthenticationException(
                sprintf(
                    'Shared secret must be exactly %d characters long',
                    Constants::SHARED_SECRET_LENGTH
                )
            );
        }

        if (! ctype_alnum($sharedSecret)) {
            throw new AuthenticationException('Shared secret must contain only alphanumeric characters');
        }
    }

    /**
     * Check if authentication is enabled.
     */
    public function isAuthenticationEnabled(): bool
    {
        return $this->sharedSecret !== null;
    }

    /**
     * Set or update the shared secret.
     */
    public function setSharedSecret(string $sharedSecret): void
    {
        $this->validateSharedSecret($sharedSecret);
        $this->sharedSecret = $sharedSecret;
    }
}
