#!/usr/bin/env bash
#
# Package a git ref of this repository into a distributable zip.
#
# The archive is built from the commit itself (git archive), so uncommitted
# working-tree changes never leak into the package. Output lands in dist/ as
#   <repo>-<branch>-<shortsha>.zip
#   <repo>-<branch>-<shortsha>.zip.sha256
#
# Usage:
#   scripts/package-branch.sh [options]
#
# Options:
#   -r, --ref <ref>     Git ref to package (default: main)
#   -o, --out <dir>     Output directory (default: dist)
#       --with-vendor   Bundle vendor/ by running composer install --no-dev
#       --fetch         Fetch the ref from origin before packaging
#       --keep-staging  Keep the staging tree instead of deleting it
#   -h, --help          Show this help
#
set -euo pipefail

REF="main"
OUT_DIR="dist"
WITH_VENDOR=0
DO_FETCH=0
KEEP_STAGING=0

log()  { printf '==> %s\n' "$*"; }
warn() { printf '!!  %s\n' "$*" >&2; }
die()  { printf 'error: %s\n' "$*" >&2; exit 1; }

usage() {
    awk 'NR == 1 { next } /^#/ { sub(/^# ?/, ""); print; next } { exit }' "$0"
}

while [ $# -gt 0 ]; do
    case "$1" in
        -r|--ref)        REF="${2:?--ref needs a value}"; shift 2 ;;
        -o|--out)        OUT_DIR="${2:?--out needs a value}"; shift 2 ;;
        --with-vendor)   WITH_VENDOR=1; shift ;;
        --fetch)         DO_FETCH=1; shift ;;
        --keep-staging)  KEEP_STAGING=1; shift ;;
        -h|--help)       usage; exit 0 ;;
        *)               die "unknown option: $1 (try --help)" ;;
    esac
done

REPO_ROOT=$(git rev-parse --show-toplevel 2>/dev/null) || die "not inside a git repository"
cd "$REPO_ROOT"

if [ "$DO_FETCH" = 1 ]; then
    log "Fetching $REF from origin"
    git fetch --quiet origin "$REF" || warn "could not fetch $REF from origin, using the local ref"
fi

COMMIT=$(git rev-parse --verify --quiet "${REF}^{commit}") || die "ref not found: $REF"
SHORT=$(git rev-parse --short=7 "$COMMIT")
BRANCH=$(git rev-parse --abbrev-ref "$REF" 2>/dev/null || true)
if [ -z "$BRANCH" ] || [ "$BRANCH" = "HEAD" ]; then
    BRANCH="$REF"
fi

if [ -n "$(git status --porcelain)" ]; then
    warn "working tree has uncommitted changes; they are NOT included (archiving $SHORT)"
fi

REMOTE_URL=$(git remote get-url origin 2>/dev/null | sed -E 's#//[^/@]*@#//#' || true)
REPO_NAME=$(basename "${REMOTE_URL:-$REPO_ROOT}" .git)
[ -n "$REPO_NAME" ] || REPO_NAME=$(basename "$REPO_ROOT")
SLUG=$(printf '%s' "$BRANCH" | tr '/' '-')
NAME="${REPO_NAME}-${SLUG}-${SHORT}"

mkdir -p "$OUT_DIR"
OUT_ABS=$(cd "$OUT_DIR" && pwd)
ZIP_FILE="$OUT_ABS/$NAME.zip"

STAGE_ROOT=$(mktemp -d "${TMPDIR:-/tmp}/package-XXXXXX")
STAGE_DIR="$STAGE_ROOT/$NAME"
mkdir -p "$STAGE_DIR"

cleanup() {
    if [ "$KEEP_STAGING" = 1 ]; then
        log "Staging tree kept at $STAGE_DIR"
    else
        rm -rf "$STAGE_ROOT"
    fi
}
trap cleanup EXIT

log "Exporting $BRANCH ($SHORT) from git"
git archive --format=tar "$COMMIT" | tar -xf - -C "$STAGE_DIR"

# Runtime directories Laravel writes to; absent from git, so create them empty.
for d in \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    storage/app/public \
    bootstrap/cache
do
    mkdir -p "$STAGE_DIR/$d"
done

if [ "$WITH_VENDOR" = 1 ]; then
    command -v composer >/dev/null 2>&1 || die "--with-vendor needs composer on PATH"
    log "Installing production dependencies (composer install --no-dev)"
    ( cd "$STAGE_DIR" \
        && composer install --no-dev --no-interaction --quiet \
            --optimize-autoloader --ignore-platform-reqs --no-scripts )
else
    warn "vendor/ not bundled; run 'composer install --no-dev --optimize-autoloader' on the target"
fi

{
    echo "name:       $NAME"
    echo "repository: ${REMOTE_URL:-unknown}"
    echo "branch:     $BRANCH"
    echo "commit:     $COMMIT"
    echo "built:      $(date -u '+%Y-%m-%dT%H:%M:%SZ')"
    echo "vendor:     $([ "$WITH_VENDOR" = 1 ] && echo bundled || echo excluded)"
    echo "contents:   git-tracked files of the commit above, plus empty runtime dirs"
} > "$STAGE_DIR/BUILD-INFO.txt"

log "Writing $ZIP_FILE"
rm -f "$ZIP_FILE"
if command -v zip >/dev/null 2>&1; then
    ( cd "$STAGE_ROOT" && zip -q -r "$ZIP_FILE" "$NAME" )
elif command -v python3 >/dev/null 2>&1; then
    python3 - "$STAGE_ROOT" "$NAME" "$ZIP_FILE" <<'PY'
import os
import sys
import zipfile

root, name, out = sys.argv[1], sys.argv[2], sys.argv[3]
base = os.path.join(root, name)

with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
    for dirpath, dirnames, filenames in os.walk(base):
        dirnames.sort()
        filenames.sort()
        zf.write(dirpath, os.path.relpath(dirpath, root) + "/")
        for filename in filenames:
            full = os.path.join(dirpath, filename)
            zf.write(full, os.path.relpath(full, root))
PY
else
    die "need 'zip' or 'python3' on PATH"
fi

if command -v sha256sum >/dev/null 2>&1; then
    ( cd "$OUT_ABS" && sha256sum "$NAME.zip" > "$NAME.zip.sha256" )
elif command -v shasum >/dev/null 2>&1; then
    ( cd "$OUT_ABS" && shasum -a 256 "$NAME.zip" > "$NAME.zip.sha256" )
else
    python3 - "$ZIP_FILE" "$ZIP_FILE.sha256" <<'PY'
import hashlib
import sys

digest = hashlib.sha256()
with open(sys.argv[1], "rb") as fh:
    for chunk in iter(lambda: fh.read(1 << 20), b""):
        digest.update(chunk)
with open(sys.argv[2], "w") as out:
    out.write(f"{digest.hexdigest()}  {sys.argv[1].rsplit('/', 1)[-1]}\n")
PY
fi

ENTRIES=$(python3 -c 'import sys, zipfile; print(len(zipfile.ZipFile(sys.argv[1]).namelist()))' "$ZIP_FILE" 2>/dev/null || echo "?")

printf '\n'
log "Package ready"
printf '    file:    %s\n' "$ZIP_FILE"
printf '    size:    %s\n' "$(du -h "$ZIP_FILE" | cut -f1)"
printf '    entries: %s\n' "$ENTRIES"
printf '    sha256:  %s\n' "$(cut -d' ' -f1 "$ZIP_FILE.sha256")"
printf '    source:  %s @ %s\n' "$BRANCH" "$SHORT"
printf '\n    Note: .env is not included. Provide it (or the equivalent environment\n'
printf '    variables) on the target host before starting the app.\n'
