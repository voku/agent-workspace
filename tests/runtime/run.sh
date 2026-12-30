#!/usr/bin/env bash
# The staged bundle does its work where there is no PHP, no Composer, no Agent Loop and no network.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
[ "$#" -eq 2 ] || { echo "usage: $0 <install-dir> <evidence-dir>" >&2; exit 2; }
PKG="$(realpath "$1")"
mkdir -p "$2"
OUT="$(realpath "$2")"
for tool in jq python3 ip sudo unshare; do
    command -v "$tool" > /dev/null || { echo "missing tool: $tool" >&2; exit 2; }
done
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

python3 "$ROOT/bin/check-licences" "$PKG/licenses"
cp "$PKG/agent-workspace-runtime/THIRD_PARTY_NOTICES.md" "$OUT/bundle-notices.md"

# An archive that is not the pinned one is refused, and nothing is staged.
mkdir "$WORK/other"
cp -r "$ROOT/bin" "$ROOT/licenses" "$ROOT/LICENSE" "$ROOT/THIRD-PARTY-NOTICES.md" "$WORK/other/"
sed "s/^AGENT_LOOP_BUNDLE_SHA256=.*/AGENT_LOOP_BUNDLE_SHA256=$(printf '0%.0s' {1..64})/" "$ROOT/blood-pins.env" > "$WORK/other/blood-pins.env"
if "$WORK/other/bin/stage-bundle" "$PKG/agent-workspace" "$WORK/refused" > "$OUT/other-archive.txt" 2>&1; then
    echo "an archive with another checksum was staged" >&2
    exit 1
fi
grep -Fq 'is not the pinned archive' "$OUT/other-archive.txt"
[ ! -e "$WORK/refused" ]

# System commands only, no PHP or Composer.
mkdir -p "$WORK/tools" "$WORK/home" "$WORK/state"
for tool in /usr/bin/*; do
    name="${tool##*/}"
    case "$name" in php*|composer*|pear*|pecl*|agent-loop*) continue ;; esac
    [ -x "$tool" ] && [ -f "$tool" ] && ln -s "$tool" "$WORK/tools/$name"
done
ln -sf "$(command -v ip)" "$WORK/tools/ip"

# As the calling user, in a namespace without a network.
sudo -n unshare -n -- sudo -n -u "#$(id -u)" /usr/bin/env -i \
  PATH="$WORK/tools" HOME="$WORK/home" XDG_STATE_HOME="$WORK/state" XDG_CONFIG_HOME="$WORK/home/config" \
  LANG=C.UTF-8 SHELL=/bin/sh TERM=xterm-256color \
  /bin/bash "$ROOT/tests/runtime/offline.sh" "$PKG" "$OUT" "$WORK/project"
