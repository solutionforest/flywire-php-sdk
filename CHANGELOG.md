# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.3.0] - 2026-12-12

### Added

- `payer_fills_details` for Checkout: when `true`, the sender fields are optional because Flywire Checkout collects them from the payer. Sender fields that are given are still validated, the amount is still required, and the flag is not sent to Flywire. `createPayment()` is unchanged.

## [0.2.1] - 2026-12-12

### Changed

- Support Guzzle 8 (`guzzlehttp/guzzle ^7.0 || ^8.0`).

### Fixed

- HTTP error responses are handled through `BadResponseException`, so a connection failure under Guzzle 8 raises `ApiException` instead of a fatal "undefined method `getResponse()`" error.

## [0.2.0] - 2026-12-12

### Security

- Callback processing now requires a shared secret and verifies the digest before parsing the body. Call `$flywire->processCallback($rawBody, $headers)` or use `$flywire->processCallback()` to read the current request.
- Digest header names are case-insensitive. PHP server headers and single-value Laravel and Symfony header lists are supported. Duplicate digests are rejected.

## [0.1.0] - 2026-12-12

### Added

- Initial public release of the Flywire PHP SDK under the MIT license.
- Framework-agnostic Flywire Checkout integration (`Flywire`, `Checkout`, `CheckoutService`).
- JSON API client for creating payments, creating tokenized sessions and reading payment status.
- Callback handling with HMAC-SHA256 verification of the raw request body via `X-Flywire-Digest`.
- Status helpers for `initiated`, `processed`, `guaranteed`, `delivered`, `failed`, `cancelled` and `reversed`.
- Configuration validation, including the 24-character alphanumeric shared-secret rule.
- Offline Pest test suite using Guzzle's `MockHandler`.
- PHPStan level 10 static analysis and Laravel Pint code style.
- CI matrix for PHP 8.2, 8.3 and 8.4, plus a `prefer-lowest` job.
