<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Core;

use SolutionForest\Flywire\Exceptions\ValidationException;

class Config
{
    /** @var array<string, mixed> */
    private array $config;

    public const ENV_DEMO = 'demo';

    public const ENV_PRODUCTION = 'production';

    public const VALID_ENVIRONMENTS = [
        self::ENV_DEMO,
        self::ENV_PRODUCTION,
    ];

    public const VALID_LOCALES = [
        'en', 'ja', 'zh-CN', 'es-ES', 'fr-FR', 'ko', 'pt-PT', 'cy-GB', 'ar', 'id', 'vi',
    ];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->getDefaults(), $config);
        $this->validate();
    }

    /**
     * @return array<string, mixed>
     */
    private function getDefaults(): array
    {
        return [
            'env' => self::ENV_DEMO,
            'locale' => 'en',
            'provider' => 'embed2.0',
            'callback_version' => 2,
            'days_to_expire' => 90,
            'debug' => false,
            'timeout' => 30,
            'user_agent' => 'Flywire-PHP-SDK/0.1',
        ];
    }

    private function validate(): void
    {
        /** @var array<string, list<string>> $errors */
        $errors = [];

        if (! in_array($this->config['env'], self::VALID_ENVIRONMENTS, true)) {
            $errors['env'] = ['Environment must be one of: ' . implode(', ', self::VALID_ENVIRONMENTS)];
        }

        if (! in_array($this->config['locale'], self::VALID_LOCALES, true)) {
            $errors['locale'] = ['Locale must be one of: ' . implode(', ', self::VALID_LOCALES)];
        }

        $daysToExpire = $this->config['days_to_expire'] ?? null;
        if ($daysToExpire !== null) {
            if (! is_numeric($daysToExpire)) {
                $errors['days_to_expire'] = ['Days to expire must be a number'];
            } else {
                $days = (int) $daysToExpire;
                if ($days < 1 || $days > 90) {
                    $errors['days_to_expire'] = ['Days to expire must be between 1 and 90'];
                }
            }
        }

        if (! empty($errors)) {
            throw new ValidationException('Configuration validation failed', $errors);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->config[$key] = $value;
        $this->validate();
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->config;
    }

    public function getApiBaseUrl(): string
    {
        return $this->config['env'] === self::ENV_PRODUCTION
            ? 'https://gateway.flywire.com'
            : 'https://gateway.demo.flywire.com';
    }

    public function getCheckoutScriptUrl(): string
    {
        return 'https://payment.flywire.com/assets/js/checkout.js';
    }

    public function getTokenizationUrl(): string
    {
        return $this->getApiBaseUrl() . '/v1/embedded/session';
    }

    public function getTransfersUrl(): string
    {
        return $this->getApiBaseUrl() . '/v1/transfers.json';
    }

    public function isProduction(): bool
    {
        return $this->config['env'] === self::ENV_PRODUCTION;
    }

    public function isDebug(): bool
    {
        return (bool) $this->config['debug'];
    }
}
