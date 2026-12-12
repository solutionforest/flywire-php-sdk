<?php

use SolutionForest\Flywire\Core\Config;
use SolutionForest\Flywire\Exceptions\ValidationException;

describe('Config', function () {
    test('default configuration', function () {
        $config = new Config;

        expect($config->get('env'))->toBe('demo')
            ->and($config->get('locale'))->toBe('en')
            ->and($config->get('provider'))->toBe('embed2.0')
            ->and($config->get('callback_version'))->toBe(2)
            ->and($config->get('days_to_expire'))->toBe(90)
            ->and($config->get('debug'))->toBeFalse()
            ->and($config->get('timeout'))->toBe(30)
            ->and($config->get('user_agent'))->toBe('Flywire-PHP-SDK/0.1');
    });

    test('custom configuration', function () {
        $customConfig = [
            'env' => 'production',
            'locale' => 'fr-FR',
            'debug' => true,
            'timeout' => 60,
        ];

        $config = new Config($customConfig);

        expect($config->get('env'))->toBe('production')
            ->and($config->get('locale'))->toBe('fr-FR')
            ->and($config->get('debug'))->toBeTrue()
            ->and($config->get('timeout'))->toBe(60)
            ->and($config->get('provider'))->toBe('embed2.0'); // Default value
    });

    test('invalid environment throws exception', function () {
        expect(fn () => new Config(['env' => 'invalid']))
            ->toThrow(ValidationException::class, 'Configuration validation failed');
    });

    test('invalid locale throws exception', function () {
        expect(fn () => new Config(['locale' => 'invalid']))
            ->toThrow(ValidationException::class, 'Configuration validation failed');
    });

    test('invalid days to expire throws exception', function () {
        expect(fn () => new Config(['days_to_expire' => 100]))
            ->toThrow(ValidationException::class, 'Configuration validation failed');
    });

    test('valid days to expire range', function () {
        $config1 = new Config(['days_to_expire' => 1]);
        expect($config1->get('days_to_expire'))->toBe(1);

        $config2 = new Config(['days_to_expire' => 90]);
        expect($config2->get('days_to_expire'))->toBe(90);
    });

    test('get with default value', function () {
        $config = new Config;

        expect($config->get('non_existent', 'default_value'))->toBe('default_value')
            ->and($config->get('non_existent'))->toBeNull();
    });

    test('set method', function () {
        $config = new Config;
        $config->set('custom_key', 'custom_value');

        expect($config->get('custom_key'))->toBe('custom_value');
    });

    test('set invalid configuration throws exception', function () {
        $config = new Config;

        expect(fn () => $config->set('env', 'invalid'))
            ->toThrow(ValidationException::class);
    });

    test('all method returns array', function () {
        $customConfig = ['env' => 'production', 'debug' => true];
        $config = new Config($customConfig);

        $all = $config->all();

        expect($all)->toBeArray()
            ->and($all['env'])->toBe('production')
            ->and($all['debug'])->toBeTrue()
            ->and($all['locale'])->toBe('en'); // Default value
    });

    test('api base url generation', function () {
        $demoConfig = new Config(['env' => 'demo']);
        expect($demoConfig->getApiBaseUrl())->toBe('https://gateway.demo.flywire.com');

        $prodConfig = new Config(['env' => 'production']);
        expect($prodConfig->getApiBaseUrl())->toBe('https://gateway.flywire.com');
    });

    test('checkout script url', function () {
        $config = new Config;
        expect($config->getCheckoutScriptUrl())->toBe('https://payment.flywire.com/assets/js/checkout.js');
    });

    test('tokenization url generation', function () {
        $demoConfig = new Config(['env' => 'demo']);
        expect($demoConfig->getTokenizationUrl())->toBe('https://gateway.demo.flywire.com/v1/embedded/session');

        $prodConfig = new Config(['env' => 'production']);
        expect($prodConfig->getTokenizationUrl())->toBe('https://gateway.flywire.com/v1/embedded/session');
    });

    test('transfers url generation', function () {
        $demoConfig = new Config(['env' => 'demo']);
        expect($demoConfig->getTransfersUrl())->toBe('https://gateway.demo.flywire.com/v1/transfers.json');

        $prodConfig = new Config(['env' => 'production']);
        expect($prodConfig->getTransfersUrl())->toBe('https://gateway.flywire.com/v1/transfers.json');
    });

    test('is production environment detection', function () {
        $demoConfig = new Config(['env' => 'demo']);
        expect($demoConfig->isProduction())->toBeFalse();

        $prodConfig = new Config(['env' => 'production']);
        expect($prodConfig->isProduction())->toBeTrue();
    });

    test('is debug mode detection', function () {
        $config = new Config(['debug' => false]);
        expect($config->isDebug())->toBeFalse();

        $debugConfig = new Config(['debug' => true]);
        expect($debugConfig->isDebug())->toBeTrue();
    });

    test('valid environments constant', function () {
        expect(Config::VALID_ENVIRONMENTS)->toContain('demo')
            ->and(Config::VALID_ENVIRONMENTS)->toContain('production')
            ->and(Config::VALID_ENVIRONMENTS)->toHaveCount(2);
    });

    test('valid locales constant', function () {
        expect(Config::VALID_LOCALES)->toContain('en')
            ->and(Config::VALID_LOCALES)->toContain('fr-FR')
            ->and(Config::VALID_LOCALES)->toContain('zh-CN')
            ->and(count(Config::VALID_LOCALES))->toBeGreaterThan(5);
    });
});
