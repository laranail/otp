# Contributing

Where this file is silent, the [laranail contributing guide](https://github.com/laranail/.github/blob/HEAD/CONTRIBUTING.md) applies.

Thanks for helping improve `laranail/otp`.

## Getting set up

```bash
composer install
composer lint
composer test
```

Requires PHP `^8.4.1 || ^8.5`.

## What must pass

- **Style**: `composer pint-fix` applies the Laravel Pint preset; `composer lint` checks it.
- **Tests**: `composer test` (Pest).

## About this package

The package ships a migration and an Eloquent model, so a change to stored-code shape is a
migration plus a model change, and existing rows have to survive it.

## Pull requests

Changes reach `main` through a pull request. CI runs on the pull request, not on a push to a
branch, so a green tick means the change was gated rather than reported on after the fact.

- Tests added or updated for new behaviour, where the package has a suite
- `composer lint` clean
- `CHANGELOG.md` updated under `## Unreleased` for anything user-facing
- Commits follow [Conventional Commits](https://www.conventionalcommits.org/)
- No AI attribution anywhere: not in commits, PR titles or bodies, code comments or docs

## Security

See [`SECURITY.md`](SECURITY.md). Do not open a public issue for a vulnerability.
