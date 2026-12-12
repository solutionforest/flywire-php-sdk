# Contributing

Thanks for taking the time to improve the Flywire PHP SDK.

## Requirements

- PHP 8.2 or newer
- Composer 2

## Setup

```bash
git clone https://github.com/solutionforest/flywire-php-sdk.git
cd flywire-php-sdk
composer install
```

## Before opening a pull request

Run the full quality suite:

```bash
composer quality
```

Or run each check separately:

```bash
composer cs:check   # Laravel Pint, check only
composer analyse    # PHPStan level 10, zero errors
composer test       # Pest
```

`composer cs:fix` applies Pint's fixes for you.

## Guidelines

- Keep the SDK framework-agnostic. Do not add framework dependencies.
- Add tests for behavioural changes. Tests must pass offline: mock HTTP with a Guzzle
  `MockHandler` and never call the real Flywire network.
- Keep PHPStan at level 10 with zero errors. Do not add a baseline or `@phpstan-ignore`
  comments; fix the types instead.
- Use [Conventional Commits](https://www.conventionalcommits.org/) titles, for example
  `feat: add tokenized session helper` or `fix: reject stale callbacks`.
- Update `CHANGELOG.md` for user-visible changes.
- Do not commit secrets, real recipient codes, portal codes, customer data or internal
  hostnames. Use obviously fake test values such as `TestSharedSecret00000000`.

## Continuous integration

CI runs on GitHub-hosted `ubuntu-latest` runners only. It executes Pint, PHPStan and Pest
on PHP 8.2, 8.3 and 8.4, plus a `prefer-lowest` dependency job. A pull request must be
green before it can be merged.

## Security

Never report a vulnerability in a public issue. Follow [SECURITY.md](SECURITY.md).
