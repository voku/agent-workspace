#!/usr/bin/env bash
# A separate proof: real owner writes/reads and native rendering in a network namespace with no PHP on PATH.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
[ "$#" -eq 2 ] || { echo "usage: $0 <install-dir> <evidence-dir>" >&2; exit 2; }
PKG="$(realpath "$1")"
OUT="$(realpath "$2")"
RT="$PKG/agent-workspace-runtime"
mkdir -p "$OUT"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

# Real system selection, when the runner's default PHP satisfies our runtime contract.
"$RT/agent-loop" --workspace-runtime-info > "$OUT/system-runtime.json"
jq -e '.source == "system" and (.extensions | index("mbstring") != null)' "$OUT/system-runtime.json"

# Give the restricted PATH only system commands, never PHP or Composer.
mkdir -p "$WORK/tools" "$WORK/noextension" "$WORK/home" "$WORK/state"
for tool in /usr/bin/*; do
    name="${tool##*/}"
    case "$name" in php*|composer*|pear*|pecl*) continue ;; esac
    [ -x "$tool" ] && [ -f "$tool" ] && ln -s "$tool" "$WORK/tools/$name"
done
ln -sf "$(command -v ip)" "$WORK/tools/ip"
# This is a real PHP process with its ini disabled, not a fake version string.
system_php="$(command -v php)"
printf '#!/bin/sh\nexec "%s" -n "$@"\n' "$system_php" > "$WORK/noextension/php"
chmod +x "$WORK/noextension/php"
# The Ubuntu CI PHP has mbstring as a shared extension; prove this negative case really lacks it.
"$WORK/noextension/php" -r 'exit(extension_loaded("mbstring") ? 1 : 0);'
env PATH="$WORK/noextension:$WORK/tools" "$RT/agent-loop" --workspace-runtime-info > "$OUT/missing-extension-runtime.json"
jq -e '.source == "bundled"' "$OUT/missing-extension-runtime.json"

# Execute the rest in the real no-network namespace, as the original (non-root) user.
# No runtime PATH changes are made by our app; project commands see exactly this restricted PATH.
sudo -n unshare -n -- sudo -n -u "#$(id -u)" /usr/bin/env -i \
  PATH="$WORK/tools" HOME="$WORK/home" XDG_STATE_HOME="$WORK/state" XDG_CONFIG_HOME="$WORK/home/config" \
  LANG=C.UTF-8 SHELL=/bin/sh TERM=xterm-256color \
  /bin/bash "$ROOT/tests/runtime/offline.sh" "$PKG" "$OUT" "$WORK/project"
