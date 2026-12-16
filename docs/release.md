# Release

How a version of `laranail/otp` is cut.

## Steps

1. Run the gates CI runs: `composer test`, `composer lint`, `composer phpstan`, and `npm install && npm test` for the browser module. Run the suite once on MySQL and once on PostgreSQL as well, with the `DB_*` variables described in [Installation](installation.md). CI runs the last one as the `JavaScript` workflow (job `Node tests`, Node 22).
2. Run `php artisan laranail::otp.doctor --strict` in a test application.
3. Move the `[Unreleased]` entries in `CHANGELOG.md` under `## [X.Y.Z] - YYYY-MM-DD`.
4. Merge through a pull request, then tag the merged commit: `vX.Y.Z-rc.N` first, and the final `vX.Y.Z` on the reviewed commit.

Tags are final: never move, delete or reuse one, and ship a fix as the next number. Pre-release tags use dotted identifiers (`-rc.1`, not `-rc1`), which Composer reads as a release candidate.

## Versioning

Semver, pre-1.0: a minor may change the public surface. The public surface is the `Otp` facade and `Contracts\Otp`, the builders, the events, the config keys, the publish tags, the component names and attributes, the `otp.js` exports, and the tables. Deprecated calls stay until the release named in [Upgrading](upgrading.md).

---

[← Docs index](../README.md#documentation)
