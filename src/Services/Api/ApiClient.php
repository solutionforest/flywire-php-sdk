<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Services\Api;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Core\Constants;
use SolutionForest\Flywire\Core\Contracts\ApiClientInterface;
use SolutionForest\Flywire\Exceptions\ApiException;
use SolutionForest\Flywire\Exceptions\AuthenticationException;
use SolutionForest\Flywire\Exceptions\ValidationException;
use SolutionForest\Flywire\Services\Auth\AuthService;
use SolutionForest\Flywire\Support\ArrayHelper;
use SolutionForest\Flywire\Validation\PaymentValidator;

class ApiClient implements ApiClientInterface
{
    private Client $httpClient;

    private Config $config;

    private AuthService $authService;

    private PaymentValidator $validator;

    public function __construct(
        Config $config,
        ?AuthService $authService = null,
        ?Client $httpClient = null,
        ?PaymentValidator $validator = null
    ) {
        $this->config = $config;
        $this->authService = $authService ?? new AuthService;
        $this->validator = $validator ?? new PaymentValidator;

        $this->httpClient = $httpClient ?? new Client([
            'timeout' => self::seconds($config->get('timeout'), Constants::DEFAULT_TIMEOUT),
            'connect_timeout' => self::seconds($config->get('connect_timeout'), Constants::DEFAULT_CONNECT_TIMEOUT),
            'headers' => [
                Constants::HEADER_USER_AGENT => self::userAgent($config->get('user_agent')),
                Constants::HEADER_CONTENT_TYPE => Constants::CONTENT_TYPE_JSON,
            ],
        ]);
    }

    /**
     * Create a payment via the JSON API.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPayment(array $data): PaymentResponse
    {
        // Validate payment data
        $validationResult = $this->validator->validate($data);
        if (! $validationResult->isValid()) {
            throw new ValidationException('Payment validation failed', $validationResult->getErrors());
        }

        // Prepare request payload
        $payload = $this->preparePaymentPayload($data);
        $jsonPayload = json_encode($payload);

        if ($jsonPayload === false || json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('Failed to encode payment data as JSON: ' . json_last_error_msg());
        }

        try {
            $response = $this->makeRequest('POST', $this->config->getTransfersUrl(), $jsonPayload);

            return $this->parsePaymentResponse($response);
        } catch (BadResponseException $e) {
            $this->handleRequestException($e);
        } catch (GuzzleException $e) {
            throw new ApiException('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Get payment status by payment ID.
     */
    public function getPaymentStatus(string $paymentId): StatusResponse
    {
        if (empty($paymentId)) {
            throw new ValidationException('Payment ID is required');
        }

        try {
            $url = $this->config->getApiBaseUrl() . "/v1/payments/{$paymentId}.json";
            $response = $this->makeRequest('GET', $url);

            return $this->parseStatusResponse($response);
        } catch (BadResponseException $e) {
            $this->handleRequestException($e);
        } catch (GuzzleException $e) {
            throw new ApiException('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Create a tokenized session for checkout.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTokenizedSession(array $data): TokenResponse
    {
        // Validate tokenization data
        $validationResult = $this->validator->validate($data);
        if (! $validationResult->isValid()) {
            throw new ValidationException('Tokenization validation failed', $validationResult->getErrors());
        }

        // Prepare tokenization payload
        $payload = $this->prepareTokenizationPayload($data);
        $jsonPayload = json_encode($payload);

        if ($jsonPayload === false || json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('Failed to encode tokenization data as JSON: ' . json_last_error_msg());
        }

        try {
            $response = $this->makeRequest('POST', $this->config->getTokenizationUrl(), $jsonPayload);

            return $this->parseTokenResponse($response);
        } catch (BadResponseException $e) {
            $this->handleRequestException($e);
        } catch (GuzzleException $e) {
            throw new ApiException('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Make an HTTP request with authentication if configured.
     */
    private function makeRequest(string $method, string $url, ?string $body = null): ResponseInterface
    {
        $headers = [
            Constants::HEADER_CONTENT_TYPE => Constants::CONTENT_TYPE_JSON,
        ];

        // Add authentication headers if available
        if ($body && $this->authService->isAuthenticationEnabled()) {
            $authHeaders = $this->authService->getAuthHeaders($body);
            $headers = array_merge($headers, $authHeaders);
        }

        $options = [
            'headers' => $headers,
        ];

        if ($body) {
            $options['body'] = $body;
        }

        if ($this->config->isDebug()) {
            error_log("Flywire API Request: {$method} {$url}");
            if ($body) {
                error_log("Flywire API Request Body: {$body}");
            }
        }

        return $this->httpClient->request($method, $url, $options);
    }

    /**
     * Prepare payment payload for API request.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    private function preparePaymentPayload(array $data): array
    {
        $payload = [];

        // Required fields
        $requiredFields = [
            'provider',
            'payment_destination',
            'amount',
            'country',
        ];

        foreach ($requiredFields as $field) {
            if (isset($data[$field])) {
                $payload[$field] = $data[$field];
            }
        }

        // Optional fields
        $optionalFields = [
            'max_amount',
            'days_to_expire',
            'return_cta',
            'return_cta_name',
            'callback_url',
            'callback_id',
            'callback_version',
            'locale',
            'allow_to_edit_payer_information',
        ];

        foreach ($optionalFields as $field) {
            if (isset($data[$field])) {
                $payload[$field] = $data[$field];
            }
        }

        // Sender fields
        $senderFields = [
            'sender_email',
            'sender_first_name',
            'sender_middle_name',
            'sender_last_name',
            'sender_address1',
            'sender_address2',
            'sender_city',
            'sender_state',
            'sender_country',
            'sender_zip',
            'sender_phone',
        ];

        foreach ($senderFields as $field) {
            if (isset($data[$field])) {
                $payload[$field] = $data[$field];
            }
        }

        // Dynamic fields
        if (isset($data['dynamic_fields']) && is_array($data['dynamic_fields'])) {
            $payload['dynamic_fields'] = $data['dynamic_fields'];
        } else {
            // Map individual dynamic fields
            $dynamicFields = [
                'student_id',
                'student_first_name',
                'student_last_name',
                'student_email',
            ];

            $mappedDynamicFields = [];
            foreach ($dynamicFields as $field) {
                if (isset($data[$field])) {
                    $mappedDynamicFields[$field] = $data[$field];
                }
            }

            if (! empty($mappedDynamicFields)) {
                $payload['dynamic_fields'] = $mappedDynamicFields;
            }
        }

        // Items/allocations
        if (isset($data['items']) && is_array($data['items'])) {
            $payload['items'] = $data['items'];
        }

        return $payload;
    }

    /**
     * Prepare tokenization payload.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    private function prepareTokenizationPayload(array $data): array
    {
        $payload = [];

        // Recipient information
        if (isset($data['recipient'])) {
            $payload['recipient'] = [
                'id' => $data['recipient'],
            ];

            // Add optional recipient fields
            $recipientFields = [
                'relationship',
                'payment_type',
                'student_date_of_birth',
                'student_id',
                'student_first_name',
                'student_last_name',
                'student_email',
            ];

            foreach ($recipientFields as $field) {
                if (isset($data[$field])) {
                    $payload['recipient'][$field] = $data[$field];
                }
            }
        }

        // Sender information
        $senderFields = [
            'first_name' => 'sender_first_name',
            'last_name' => 'sender_last_name',
            'country' => 'sender_country',
            'address1' => 'sender_address1',
            'address2' => 'sender_address2',
            'city' => 'sender_city',
            'state' => 'sender_state',
            'zip' => 'sender_zip',
            'email' => 'sender_email',
            'phone' => 'sender_phone',
        ];

        $senderData = [];
        foreach ($senderFields as $apiField => $dataField) {
            if (isset($data[$dataField])) {
                $senderData[$apiField] = $data[$dataField];
            }
        }

        if (! empty($senderData)) {
            $payload['sender'] = $senderData;
        }

        // Items/amount
        if (isset($data['items']) && is_array($data['items'])) {
            $payload['items'] = $data['items'];
        } elseif (isset($data['amount'])) {
            $payload['items'] = ['amount' => $this->stringify($data['amount'])];
        }

        // Callback information
        if (isset($data['callback_url']) || isset($data['callback_id']) || isset($data['callback_version'])) {
            $callback = [];

            if (isset($data['callback_id'])) {
                $callback['id'] = $data['callback_id'];
            }

            if (isset($data['callback_url'])) {
                $callback['url'] = $data['callback_url'];
            }

            if (isset($data['callback_version'])) {
                $callback['version'] = $this->stringify($data['callback_version']);
            }

            if (! empty($callback)) {
                $payload['callback'] = $callback;
            }
        }

        return $payload;
    }

    /**
     * Parse payment response.
     */
    private function parsePaymentResponse(ResponseInterface $response): PaymentResponse
    {
        $body = $response->getBody()->getContents();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            throw new ApiException('Failed to parse response JSON: ' . json_last_error_msg());
        }

        return new PaymentResponse(ArrayHelper::stringKeys($data), $response->getStatusCode());
    }

    /**
     * Parse status response.
     */
    private function parseStatusResponse(ResponseInterface $response): StatusResponse
    {
        $body = $response->getBody()->getContents();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            throw new ApiException('Failed to parse response JSON: ' . json_last_error_msg());
        }

        return new StatusResponse(ArrayHelper::stringKeys($data), $response->getStatusCode());
    }

    /**
     * Parse token response.
     */
    private function parseTokenResponse(ResponseInterface $response): TokenResponse
    {
        $body = $response->getBody()->getContents();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            throw new ApiException('Failed to parse response JSON: ' . json_last_error_msg());
        }

        return new TokenResponse(ArrayHelper::stringKeys($data), $response->getStatusCode());
    }

    private function stringify(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        throw new ApiException('Expected a string or numeric value, got ' . get_debug_type($value));
    }

    private static function seconds(mixed $value, int $default): float
    {
        return is_int($value) || is_float($value) ? (float) $value : (float) $default;
    }

    private static function userAgent(mixed $value): string
    {
        return is_string($value) && $value !== '' ? $value : 'Flywire-PHP-SDK';
    }

    /**
     * Turn an HTTP error response (4xx/5xx) into an SDK exception. Connection
     * failures carry no response and are reported as ApiException by the
     * GuzzleException handlers. BadResponseException always has a response in
     * Guzzle 7 and 8, unlike RequestException, whose getResponse() was removed
     * in Guzzle 8.
     */
    private function handleRequestException(BadResponseException $e): never
    {
        $response = $e->getResponse();

        $statusCode = $response->getStatusCode();
        $body = $response->getBody()->getContents();

        // Try to parse error response
        $errorData = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($errorData) && isset($errorData['errors'])) {
            $errors = $errorData['errors'];
            if (is_array($errors)) {
                $encoded = json_encode($errors);
                $errorMessage = $encoded !== false ? $encoded : 'Unknown API error';
            } elseif (is_string($errors)) {
                $errorMessage = $errors;
            } else {
                $errorMessage = 'Unknown API error';
            }
        } else {
            $errorMessage = $body !== '' ? $body : 'Unknown API error';
        }

        // Handle specific status codes
        switch ($statusCode) {
            case 400:
                throw new ValidationException("Bad Request: {$errorMessage}", [], $statusCode, $e);
            case 401:
                throw new AuthenticationException("Unauthorized: {$errorMessage}", $statusCode, $e);
            case 422:
                throw new ValidationException("Validation Error: {$errorMessage}", [], $statusCode, $e);
            default:
                throw new ApiException("API Error ({$statusCode}): {$errorMessage}", $statusCode, $e);
        }
    }
}
