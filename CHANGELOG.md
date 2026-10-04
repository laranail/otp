# Changelog

All notable changes to `laranail/otp` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-09-01

One-time passcode issuing and verification for Laravel.

First tagged release. The package is pre-1.0, so the public surface is still
free to change; only the latest tag receives fixes.

### Added

- `Otp` facade over the issuing and verification services.
- Eloquent model and migration for stored codes.
- Service provider registering the services and the facade.

[Unreleased]: https://github.com/laranail/otp/compare/v0.1.0...HEAD
