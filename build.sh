#!/usr/bin/env bash
# CaptchaLa OpenCart 4.x extension build.
#
# Produces release/captchala.ocmod.zip — installable via
# OpenCart admin -> Extensions -> Installer -> Upload.
# OpenCart takes the extension code from the file name, so the ZIP must be
# named captchala.ocmod.zip; it is extracted to extension/captchala/.
#
# ZIP layout:
#   install.json
#   admin/...  catalog/...
#   system/library/captchala/{Bootstrap.php,vendor/...}
#
# The SDK comes from Packagist, or from a local checkout when
# CAPTCHALA_SDK_PATH is set (composer path repository, for pre-release
# builds). The build refuses a captchala-php older than 1.2.8.
#
#   ./build.sh
#   CAPTCHALA_SDK_PATH=/path/to/captchala-php ./build.sh
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
VERSION="${VERSION:-$(cat "$HERE/VERSION" 2>/dev/null || cat "$HERE/../VERSION")}"
OUT_DIR="$HERE/release"
OUTPUT="$OUT_DIR/captchala.ocmod.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

echo "==> building captchala-opencart $VERSION"
rm -rf "$OUT_DIR"
mkdir -p "$OUT_DIR" "$STAGE/pkg" "$STAGE/sdk"

# 1. Resolve the SDK into a scratch vendor/.
cp "$HERE/composer.json" "$STAGE/sdk/composer.json"
(
    cd "$STAGE/sdk"
    if [[ -n "${CAPTCHALA_SDK_PATH:-}" ]]; then
        composer config repositories.captchala-sdk \
            "{\"type\":\"path\",\"url\":\"${CAPTCHALA_SDK_PATH}\",\"options\":{\"symlink\":false,\"versions\":{\"captchala/captchala-php\":\"1.2.9\"}}}"
    fi
    composer update --no-dev --no-interaction --no-progress --optimize-autoloader
)
# Require captchala/captchala-php 1.2.8 or newer in the bundled vendor/.
SDK_VERSION="$(php -r '$i = require $argv[1]; echo ltrim($i["versions"]["captchala/captchala-php"]["pretty_version"] ?? "", "v");' "$STAGE/sdk/vendor/composer/installed.php")"
if ! php -r 'exit(version_compare($argv[1], "1.2.8", ">=") ? 0 : 1);' "$SDK_VERSION"; then
    echo "bundled captchala-php (${SDK_VERSION:-unknown}) is older than 1.2.8; aborting" >&2
    exit 1
fi

# 2. Stage install.json + extension tree.
cp "$HERE/install.json" "$STAGE/pkg/install.json"
cp -R "$HERE/captchala/." "$STAGE/pkg/"
cp -R "$STAGE/sdk/vendor" "$STAGE/pkg/system/library/captchala/vendor"

# 3. Drop dev artefacts. installed.json is only read by Composer itself and
#    records where the SDK was resolved from.
rm -f "$STAGE/pkg/system/library/captchala/vendor/composer/installed.json"
# A local SDK checkout (CAPTCHALA_SDK_PATH) is mirrored whole: keep only the library.
rm -rf "$STAGE/pkg/system/library/captchala/vendor/captchala/captchala-php/vendor" "$STAGE/pkg/system/library/captchala/vendor/captchala/captchala-php/tests" "$STAGE/pkg/system/library/captchala/vendor"/captchala/captchala-php/README*.md "$STAGE/pkg/system/library/captchala/vendor"/captchala/captchala-php/CHANGELOG*.md
find "$STAGE/pkg/system/library/captchala/vendor" \
    \( -name '.git' -o -name '.github' -o -name 'tests' -o -name 'test' \
       -o -name 'examples' -o -name 'docs' -o -name '*.md' -o -name '*.dist' \
       -o -name '.editorconfig' -o -name '.gitignore' -o -name '.gitattributes' \
       -o -name 'phpunit.xml*' -o -name 'composer.lock' \
    \) -prune -exec rm -rf {} + 2>/dev/null || true

# 4. Version into install.json.
if command -v jq >/dev/null 2>&1; then
    tmp="$(mktemp)"
    jq --arg v "$VERSION" '.version = $v' "$STAGE/pkg/install.json" > "$tmp"
    mv "$tmp" "$STAGE/pkg/install.json"
fi

( cd "$STAGE/pkg" && zip -qr "$OUTPUT" install.json admin catalog system )
echo "==> wrote $OUTPUT"
ls -lh "$OUTPUT"
