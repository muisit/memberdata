# Releasing memberdata

Instructions for the agent that makes a release. Follow them in order. A release is made
by pushing a version tag on the `release` branch; GitHub Actions then builds and publishes
the zip. Do not build or publish a release by hand.

## How it works

- Pushing a tag `X.Y.Z` (or `vX.Y.Z`) starts `.github/workflows/release.yml`.
- The workflow fails unless the tagged commit is on `origin/release`.
- `bin/build-release.sh` fails unless the tag equals the `Version` header in `memberdata.php`
  and the file has a GitHub `Update URI` header.
- `bin/ci-build.sh` builds the generated files that are not committed: translations
  (`.mo`/`.json`), DEBUG flags set to false, `composer install --no-dev`, the front-end (`vue/` into `dist/`).
- The workflow publishes a GitHub release with `memberdata.zip`, `memberdata.zip.sha256` and
  `info.json`. The RepoUpdater plugin on the sites picks the release up from there.

## Pitfalls

- **Do not run `build_release`.** It publishes a release with a versioned zip name
  (`memberdata-X.Y.Z.zip`), which RepoUpdater does not find, and it makes the release that the
  workflow wants to create, so the workflow then fails. `build_plugin` is only for test
  deployments (see `doc/DEPLOY.md`), never for a release.
- **Tag the `release` branch, not `main`.** Merge `main` into `release` first (no force
  push, no rewriting history). A tag on any other branch fails the workflow.
- **Tag equals header.** Tag `1.2.3` requires `Version: 1.2.3` in `memberdata.php`. Do not
  put a `v` in the header. A tag with a hyphen (`1.3.0-beta.1`) is a pre-release, only
  offered to sites on the beta channel; only use it when asked.
- **The version must be higher than the previous release** and must not exist yet:
  check `git tag` and `git ls-remote --tags origin`. Never move or delete a pushed tag; if a
  release is wrong, fix it and release the next patch version. If the workflow failed before
  creating the release, you may delete that tag (locally and on origin), fix the problem on
  `release` and tag again.
- **Keep the `Update URI` header** (`https://github.com/muisit/memberdata`) in `memberdata.php`.
  Without it the build fails. Do not add a `Release Asset` header: the zip is named
  `memberdata.zip`, which is the default.
- **Do not commit build output.** `dist/`, `vendor/`, and the `.mo`/`.json` language files
  are generated in CI. Do not commit them, and do not remove them from `.gitignore`.
- **Do not leave DEBUG on by hand.** The pipeline sets `define(... DEBUG ..., true)` to false
  in the zip, but the repository keeps its value. Leave the repository as it is.
- **Files for the zip are chosen by `.gitattributes`** (`export-ignore`). When you add a new
  top-level file or directory that must be in the zip, make sure it is not ignored there;
  when it must not be in the zip, add it.
- **Pushes to GitHub can hang** for a minute. Use `timeout 120 git push ...` and retry;
  check with `git status -sb` or `git ls-remote` whether it arrived before pushing again.

## Steps

1. Make sure the work is merged in `main`, the tests pass (see `doc/TESTING.md` if
   present) and the working copy is clean: `git status`.
2. `git fetch origin` and check out `release`; make it up to date:
   `git checkout release && git merge --ff-only origin/release`.
3. Merge `main` into `release`: `git merge origin/main`. Resolve conflicts without
   dropping changes from either side.
4. Choose the new version (semantic versioning: patch for fixes, minor for features,
   major for breaking changes), and check it does not exist as a tag yet.
5. Update the version in all places:
   - `Version:` header in `memberdata.php` (the line ` * Version:`).
   - `"version"` in `vue/package.json` (and the top of `vue/package-lock.json` if it carries
     the plugin version).
   - `CHANGELOG.md`, if the repository has one: a new section `## X.Y.Z - YYYY-MM-DD` on top.
   - `readme.txt`, if it has a changelog section. Keep `Stable tag: trunk`.
6. Check before committing:
   ```bash
   php -l memberdata.php
   grep -n "Version:\|Update URI:" memberdata.php
   git diff --stat
   ```
7. Commit on `release`: `release X.Y.Z: version bump and changelog`, and push:
   `git push origin release`.
8. Tag that commit and push the tag (this starts the pipeline; ask first if you have not
   been told to publish):
   ```bash
   git tag X.Y.Z
   git push origin X.Y.Z
   ```
9. Watch the workflow until it is done: `gh run watch` (or `gh run list --workflow Release`).
   If it fails, read the log with `gh run view --log-failed`, fix the cause on `release`,
   and follow the pitfall about tags above.
10. Verify the release: `gh release view X.Y.Z` must show the three assets
    (`memberdata.zip`, `memberdata.zip.sha256`, `info.json`). Optionally download the zip and
    check that it contains `memberdata/memberdata.php` with the new version and DEBUG false, `dist/`,
    `vendor/`, and no `vue/`, `tests/` or `.po` files.
11. Merge `release` back into `main` (`git checkout main && git merge release`, push), so
    the version bump is not lost.
