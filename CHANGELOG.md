# Changelog

All notable changes to `laranail/otp` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- A `Static analysis` workflow runs `composer lint` (`laranail-pint --test` against the shared
  config) on every pull request. Nothing in CI checked formatting before, so a pull request could
  merge unformatted. It has no path filter, so it can be made a required check.

### Changed

- Test credentials are generated at run time with `TestCredentials` instead of being written into
  the tests as literals, which secret scanners reported as leaks. A new guard test,
  `tests/Architecture/NoLiteralCredentialsTest.php`, fails the suite if a literal credential is
  added back, and a second test fails it if a credential's purpose is not a single plain
  lowercase word, since secret scanners read a compound purpose as the credential itself. The
  `laranail/package-tools` floor is now `^0.1.10`, the first release that ships both checks.

- The `OtpService` is bound under `laranail.otp`, and the `Otp` facade resolves it there. `otp` is a
  flat container key any sibling package or the host application could also claim.

### Deprecated

- The bare `otp` container key. It is now an alias of `laranail.otp` and still resolves the same
  instance; `OtpServiceProvider::DEPRECATED_BINDING` names it. Resolve `laranail.otp` or use the
  facade instead. It may be removed in the next minor after 0.1. An application that rebinds `otp`
  itself now replaces the alias rather than the package's binding, so the facade keeps resolving
  the package's own service.

## [0.1.0] - 2026-09-01

One-time passcode issuing and verification for Laravel.

First tagged release. The package is pre-1.0, so the public surface is still
free to change; only the latest tag receives fixes.

### Added

- `Otp` facade over the issuing and verification services.
- Eloquent model and migration for stored codes.
- Service provider registering the services and the facade.

[Unreleased]: https://github.com/laranail/otp/compare/v0.1.0...HEAD
