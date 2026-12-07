# Release

How a version of `laranail/otp` is cut.

## Steps

1. Run the gates CI runs: `composer test`, `composer lint` and `composer phpstan`.
2. Move the `[Unreleased]` entries in `CHANGELOG.md` under `## [X.Y.Z] - YYYY-MM-DD`.
3. Merge that change to `main` through a pull request.
4. Tag the merged commit `vX.Y.Z` (or `vX.Y.Z-rc.N` to test first) and push the tag.

This repository has no release workflow, so the tag is the release. Tags are final: never move or
reuse one, and ship a fix as the next patch.

## Versioning

Semver, pre-1.0: a minor may change the public surface, and only the latest tag receives fixes. The
public surface is the `Otp` facade, `OtpService`'s public methods, the `laranail.otp` binding, the
config keys and the `otps` table.

---

[← Docs index](../README.md#documentation)
