<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Callback;

use SolutionForest\Flywire\Core\Contracts\CallbackHandlerInterface;
use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Services\Auth\AuthService;
use SolutionForest\Flywire\Support\ArrayHelper;
use SolutionForest\Flywire\Validation\CallbackValidator;

class CallbackHandler implements CallbackHandlerInterface
{
    private CallbackValidator $validator;

    private ?AuthService $authService;

    public function __construct(
        ?CallbackValidator $validator = null,
        ?AuthService $authService = null
    ) {
        $this->validator = $validator ?? new CallbackValidator;
        $this->authService = $authService;
    }

    /**
     * Validate and parse a Flywire callback payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function validateAndParse(array $payload): CallbackPayload
    {
        // Validate the callback structure
        $validationResult = $this->validator->validate($payload);
        if (! $validationResult->isValid()) {
            throw new ValidationException('Callback validation failed', $validationResult->getErrors());
        }

        return new CallbackPayload($payload);
    }

    /**
     * Validate the callback signature.
     */
    public function validateSignature(string $signature, string $payload): bool
    {
        if ($this->authService === null) {
            return true; // Skip validation if no auth service configured
        }

        return $this->authService->validateSignature($signature, $payload);
    }

    /**
     * Process a complete callback request including authentication.
     *
     * @param  array<string, mixed>  $headers
     */
    public function processCallback(array $headers, string $rawPayload): CallbackPayload
    {
        // Authenticate if auth service is available
        if ($this->authService !== null && $this->authService->isAuthenticationEnabled()) {
            if (! $this->authService->validateCallbackAuthentication($headers, $rawPayload)) {
                throw new AuthenticationException('Callback authentication failed');
            }
        }

        // Parse JSON payload
        $payload = json_decode($rawPayload, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($payload)) {
            throw new ValidationException('Invalid JSON payload: ' . json_last_error_msg());
        }

        return $this->validateAndParse(ArrayHelper::stringKeys($payload));
    }

    /**
     * Extract callback from PHP globals ($_POST, headers).
     */
    public function processGlobalCallback(): CallbackPayload
    {
        // Get raw input
        $rawPayload = file_get_contents('php://input');
        if ($rawPayload === false || empty($rawPayload)) {
            throw new ValidationException('No callback payload received');
        }

        // Get headers
        $headers = $this->getAllHeaders();

        return $this->processCallback($headers, $rawPayload);
    }

    /**
     * Create a callback response.
     */
    public function createResponse(bool $success = true, ?string $message = null): CallbackResponse
    {
        return new CallbackResponse($success, $message);
    }

    /**
     * Handle callback by event type with callbacks.
     *
     * @param  array<string, mixed>  $handlers
     */
    public function handleCallback(
        CallbackPayload $payload,
        array $handlers = []
    ): void {
        $eventType = $payload->getEventType() ?? 'default';
        $handler = $handlers[$eventType] ?? $handlers['default'] ?? null;

        if (is_callable($handler)) {
            $handler($payload);
        }
    }

    /**
     * Get all HTTP headers (cross-platform).
     *
     * @return array<string, string>
     */
    private function getAllHeaders(): array
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                $normalized = [];
                foreach ($headers as $name => $value) {
                    if (is_string($value)) {
                        $normalized[(string) $name] = $value;
                    }
                }

                return $normalized;
            }
        }

        // Fallback for servers that don't support getallheaders()
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (is_string($value) && strpos($key, 'HTTP_') === 0) {
                $header = str_replace('_', '-', substr($key, 5));
                $headers[$header] = $value;
            }
        }

        return $headers;
    }

    /**
     * Verify callback came from Flywire (additional security check).
     */
    /**
     * @param  array<string, mixed>  $headers
     */
    public function verifyCallbackOrigin(array $headers): bool
    {
        // Check User-Agent (optional additional verification)
        $userAgent = $headers['User-Agent'] ?? $headers['HTTP_USER_AGENT'] ?? '';

        // Flywire callbacks typically have specific user agent patterns
        // This is a basic check and should be enhanced based on actual Flywire specifications
        return is_string($userAgent) && $userAgent !== '';
    }

    /**
     * Log callback for debugging (if debug mode is enabled).
     */
    public function logCallback(CallbackPayload $payload, bool $debug = false): void
    {
        if (! $debug) {
            return;
        }

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event_type' => $payload->getEventType(),
            'payment_id' => $payload->getPaymentId(),
            'status' => $payload->getStatus(),
            'external_reference' => $payload->getExternalReference(),
        ];

        error_log('Flywire Callback: ' . json_encode($logData));
    }

    /**
     * Get callback statistics for monitoring.
     *
     * @param  array<array-key, CallbackPayload>  $callbacks
     *
     * @return array{total: int, by_status: array<string, int>, by_event_type: array<string, int>, by_resource: array<string, int>}
     */
    public function getCallbackStats(array $callbacks): array
    {
        /** @var array{total: int, by_status: array<string, int>, by_event_type: array<string, int>, by_resource: array<string, int>} $stats */
        $stats = [
            'total' => count($callbacks),
            'by_status' => [],
            'by_event_type' => [],
            'by_resource' => [],
        ];

        foreach ($callbacks as $callback) {
            // Count by status
            $status = $callback->getStatus() ?? 'unknown';
            $stats['by_status'][$status] = ($stats['by_status'][$status] ?? 0) + 1;

            // Count by event type
            $eventType = $callback->getEventType() ?? 'unknown';
            $stats['by_event_type'][$eventType] = ($stats['by_event_type'][$eventType] ?? 0) + 1;

            // Count by resource
            $resource = $callback->getEventResource() ?? 'unknown';
            $stats['by_resource'][$resource] = ($stats['by_resource'][$resource] ?? 0) + 1;
        }

        return $stats;
    }

    /**
     * Filter callbacks by criteria.
     *
     * @param  array<array-key, CallbackPayload>  $callbacks
     * @param  array<string, mixed>  $criteria
     *
     * @return array<array-key, CallbackPayload>
     */
    public function filterCallbacks(array $callbacks, array $criteria): array
    {
        return array_filter($callbacks, function (CallbackPayload $callback) use ($criteria) {
            foreach ($criteria as $field => $value) {
                switch ($field) {
                    case 'event_type':
                        if ($callback->getEventType() !== $value) {
                            return false;
                        }
                        break;
                    case 'status':
                        if ($callback->getStatus() !== $value) {
                            return false;
                        }
                        break;
                    case 'payment_id':
                        if ($callback->getPaymentId() !== $value) {
                            return false;
                        }
                        break;
                    case 'external_reference':
                        if ($callback->getExternalReference() !== $value) {
                            return false;
                        }
                        break;
                }
            }

            return true;
        });
    }

    /**
     * Sort callbacks by date.
     *
     * @param  array<array-key, CallbackPayload>  $callbacks
     *
     * @return list<CallbackPayload>
     */
    public function sortCallbacksByDate(array $callbacks, bool $ascending = true): array
    {
        usort($callbacks, function (CallbackPayload $a, CallbackPayload $b) use ($ascending) {
            $dateA = strtotime($a->getEventDate() ?? '');
            $dateB = strtotime($b->getEventDate() ?? '');

            if ($ascending) {
                return $dateA <=> $dateB;
            } else {
                return $dateB <=> $dateA;
            }
        });

        return $callbacks;
    }
}
