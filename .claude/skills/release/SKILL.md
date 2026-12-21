---
name: release
description: Publish a new version of slpxxv/cosmos. Use only when the user asks to release or tag a version.
---

# Release

1. Clean tree on `main`, up to date with `origin/main`.
2. `composer check`, `composer validate --strict` and `npm run build` pass.
3. Tests of `slpxxv/cosmos-customer` and `slpxxv/cosmos-cms` pass against this version.
4. Choose the number: fix = patch, new feature = minor. A removed class, renamed block or changed signature = major.
5. In `CHANGELOG.md` replace "niewydane" with the date of the release.
6. Show the user the version and the commits since the last tag, and ask for confirmation.
7. `git tag vX.Y.Z && git push origin main vX.Y.Z`. A pushed tag is never moved.
