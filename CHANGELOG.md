# Changelog

## 1.2.3 - 2026-12-21

### Merge screen fixes
- Fixed the merge button and the merge screen clearing behaviour in the admin merge dialog.

## 1.2.2 - 2026-12-20

### Release pipeline
- Added a tag-triggered GitHub Actions release pipeline (`release.yml`) that builds and publishes the release zip assets for the WordPress.org plugin repository updater.
- `ci-build` now always creates the `.pot` translation template.
- Added `doc/RELEASE.md` describing the new release procedure.
- Removed the obsolete `build_release` script.

## 1.2.1 - 2026-12-20

### RepoUpdater headers
- Added `Update URI` and `Release Asset` plugin headers pointing at the GitHub repository, so the plugin updater can find and install new release zip assets.

## 1.2.0 - 2026-12-17

### MD-4: Deployment pipeline
- Replaced `deploy_to_wordpress` with the new `build_release` script for packaging and GitHub release publishing; replaced wp-cli i18n usage with gettext and po2json.

### MD-5: Test suites
- Added a basic PHPUnit test suite for the back-end and basic Vitest unit tests for the front-end, with `doc/TESTING.md` describing how to run the test suites.

### MD-6: Test environment
- Added the `build_plugin` script for building the plugin zip (installs devDependencies for the front-end build, called from `build_release`) and `doc/DEPLOY.md` describing deployment to the WordPress test environment.

### MD-8: Merge two entries
- Added merge endpoints with pre-merge and merge filters and a merge dialog to the admin data grid; merge selection defaults are extracted into pure helpers with tests.
