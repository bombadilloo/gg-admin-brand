#!/usr/bin/env bash
# Build, sign and publish a release on GitHub. Sites pick it up within 6 hours
# (or at once via Dashboard > Updates > "Check again").
#
#   1. Set "Version: X.Y.Z" in gg-admin-brand.php and add a "## X.Y.Z" section to CHANGELOG.md.
#   2. Commit, then run:  bin/release.sh X.Y.Z
#
# Needs: gh (logged in), php with sodium, and the signing key in ~/.config/gg-admin-brand/.
set -euo pipefail
cd "$(dirname "$0")/.."

VERSION="${1:?Usage: bin/release.sh X.Y.Z}"
TAG="v$VERSION"
KEY="${GG_RELEASE_KEY:-$HOME/.config/gg-admin-brand/release-signing.key}"
ZIP=dist/gg-admin-brand.zip

die() { echo "release: $*" >&2; exit 1; }

[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || die "version must look like 1.2.3"
[ -f "$KEY" ] || die "signing key not found: $KEY"
[ -z "$(git status --porcelain)" ] || die "uncommitted changes; commit first"
grep -qE "^ \* Version: +$VERSION\$" gg-admin-brand.php || die "gg-admin-brand.php header is not Version: $VERSION"
grep -q "^## $VERSION" CHANGELOG.md || die "CHANGELOG.md has no '## $VERSION' section"
git rev-parse -q --verify "refs/tags/$TAG" >/dev/null && die "tag $TAG already exists"

# Release notes = the CHANGELOG section for this version.
NOTES="$(awk -v v="## $VERSION" '$0 ~ "^## " {p = (index($0, v) == 1)} p && $0 !~ "^## " {print}' CHANGELOG.md)"

rm -rf dist && mkdir dist
git archive --format=zip --prefix=gg-admin-brand/ -o "$ZIP" HEAD

# Sign the zip (Ed25519, detached) and check it against the public key the plugin ships with.
php -r '
  $sk  = base64_decode(trim(file_get_contents($argv[1])), true);
  $zip = file_get_contents($argv[2]);
  $sig = sodium_crypto_sign_detached($zip, $sk);
  file_put_contents($argv[2] . ".sig", base64_encode($sig) . "\n");
  preg_match("/GG_ADMIN_BRAND_RELEASE_PUBLIC_KEY.,\s*.([A-Za-z0-9+\/=]+)/", file_get_contents("includes/updater.php"), $m);
  if (!sodium_crypto_sign_verify_detached($sig, $zip, base64_decode($m[1]))) { fwrite(STDERR, "signature does not match the public key in includes/updater.php\n"); exit(1); }
' "$KEY" "$ZIP"

git tag -a "$TAG" -m "Release $TAG"
git push origin HEAD "$TAG"
gh release create "$TAG" "$ZIP" "$ZIP.sig" --title "$TAG" --notes "$NOTES"
echo "Released $TAG"
