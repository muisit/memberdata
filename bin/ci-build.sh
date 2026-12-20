#!/usr/bin/env bash
# Build step for the release pipeline (see .github/workflows/release.yml).
# Called by bin/build-release.sh (BUILD_COMMAND) in a clean clone of the tagged commit.
# Creates the generated files that are not committed: translations, vendor/ and dist/.
#
# Required environment: SLUG - the plugin folder name (and main PHP file name without .php)
set -euo pipefail
: "${SLUG:?SLUG not set}"
[ -f "$SLUG.php" ] || { echo "Main plugin file $SLUG.php not found" >&2; exit 1; }

# 1. Translations: .pot, merged .po, compiled .mo and Jed .json (as build_release does)
if ls languages/*.po >/dev/null 2>&1; then
	find . -name '*.php' -not -path './vendor/*' -not -path './node_modules/*' \
		| xgettext --force-po --language=PHP --from-code=UTF-8 --keyword=__ --package-name="$SLUG" -o "languages/$SLUG.pot" -f -
	for po in languages/*.po; do
		msgmerge --update --backup=none "$po" "languages/$SLUG.pot"
		msgfmt --check -o "${po%.po}.mo" "$po"
		npx --yes po2json "$po" "${po%.po}.json" --format jed1.x --pretty
	done
	# only the compiled files belong in the package
	rm -f languages/*.po languages/*.pot
fi

# 2. No DEBUG settings in a release
sed -i "s/\(define.*DEBUG.*\)true/\1false/I" "$SLUG.php"
if grep -qiE "define.*DEBUG.*true" "$SLUG.php"; then
	echo "DEBUG flag still true in $SLUG.php" >&2
	exit 1
fi

# 3. Back-end dependencies
if [ -f composer.json ]; then
	composer install --no-dev --optimize-autoloader --no-interaction --no-progress
fi

# 4. Front-end: vite writes its output to ../dist
if [ -f vue/package.json ]; then
	(cd vue && npm ci --include=dev --no-audit --no-fund && NODE_ENV=production npm run build)
	[ -f dist/manifest.json ] || { echo "Front-end build produced no dist/manifest.json" >&2; exit 1; }
fi
