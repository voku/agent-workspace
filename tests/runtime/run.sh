#!/usr/bin/env bash
# A separate proof: real owner writes/reads and native rendering in a network namespace with no PHP on PATH.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
[ "$#" -eq 2 ] || { echo "usage: $0 <install-dir> <evidence-dir>" >&2; exit 2; }
PKG="$(realpath "$1")"
OUT="$(realpath "$2")"
RT="$PKG/agent-workspace-runtime"
for tool in jq php realpath ip python3; do
    command -v "$tool" > /dev/null || { echo "missing tool: $tool" >&2; exit 2; }
done
mkdir -p "$OUT"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

# The committed lock licence list must match composer.lock, with Apache-2.0 chosen for the dual-licensed packages.
jq -e --slurpfile lock "$ROOT/runtime/composer.lock" '
  .distribution_policy == "MIT"
  and (.packages | length) == ($lock[0].packages | length)
  and ([.packages[].name] | sort) == ([$lock[0].packages[].name] | sort)
  and ([.packages[] | select(.name == "voku/portable-utf8" or .name == "voku/portable-utf8-emoji-data") | .chosen_licence] | unique) == ["Apache-2.0"]
' "$ROOT/runtime/lock-licences.json" > /dev/null
cp "$ROOT/runtime/lock-licences.json" "$OUT/lock-licences.json"

# Every lock package must have a staged licence file beside the runtime.
python3 "$ROOT/bin/check-licences" "$PKG/licenses"
# A missing package licence must fail the same check.
missing="$(mktemp -d)"
cp -a "$PKG/licenses/." "$missing/"
rm -rf "$missing/composer/voku/agent-loop"
if python3 "$ROOT/bin/check-licences" "$missing" > "$OUT/missing-licence-check.txt" 2>&1; then
    echo "licence check accepted a tree with no agent-loop licence" >&2
    exit 1
fi
rm -rf "$missing"

# Real system selection, when the runner's default PHP satisfies our runtime contract.
"$RT/agent-loop" --workspace-runtime-info > "$OUT/system-runtime.json"
jq -e '.source == "system" and (.extensions | index("mbstring") != null)' "$OUT/system-runtime.json"

# PHPRC must not load a caller-supplied ini into the owner process. `-r` skips
# auto_prepend_file, so this runs a real owner command (a PHP script file).
# disable_functions=proc_open is a setting the launcher does not override: if the
# caller ini is loaded, the system candidate fails the probe and source is bundled.
mkdir -p "$WORK/ini" "$WORK/phprc-project"
printf '<?php file_put_contents("%s", "prepended");\n' "$OUT/phprc-prepended" > "$WORK/ini/prepend.php"
printf 'auto_prepend_file=%s\ndisable_functions=proc_open\n' "$WORK/ini/prepend.php" > "$WORK/ini/php.ini"
printf '<?php echo "file-ok\\n";\n' > "$WORK/ini/probe.php"
PHPRC="$WORK/ini" php "$WORK/ini/probe.php" > /dev/null
[ -f "$OUT/phprc-prepended" ] || { echo "PHPRC probe did not run; the negative test would be vacuous" >&2; exit 1; }
PHPRC="$WORK/ini" php -r 'exit(function_exists("proc_open") ? 1 : 0);' \
    || { echo "PHPRC disable_functions probe did not run; the negative test would be vacuous" >&2; exit 1; }
rm -f "$OUT/phprc-prepended"
(cd "$WORK/phprc-project" && env PHPRC="$WORK/ini" PHP_INI_SCAN_DIR="$WORK/ini" "$RT/agent-loop" --workspace-runtime-info > "$OUT/phprc-runtime.json")
jq -e '.source == "system"' "$OUT/phprc-runtime.json"
(cd "$WORK/phprc-project" && env PHPRC="$WORK/ini" PHP_INI_SCAN_DIR="$WORK/ini" "$RT/agent-loop" --version > /dev/null)
[ ! -e "$OUT/phprc-prepended" ]

# COMPOSER_* names outside the old fixed list must not reach the PHP process.
mkdir -p "$WORK/php-wrap"
real_php="$(command -v php)"
cat > "$WORK/php-wrap/php" <<EOF
#!/bin/sh
env | grep '^COMPOSER' > "$OUT/composer-env.txt" || :
exec "$real_php" "\$@"
EOF
chmod +x "$WORK/php-wrap/php"
: > "$OUT/composer-env.txt"
PATH="$WORK/php-wrap:$PATH" COMPOSER_NO_INTERACTION=1 COMPOSER_REVIEW_SENTINEL=leaked \
    "$RT/agent-loop" --workspace-runtime-info > "$OUT/composer-runtime.json"
jq -e '.source == "system"' "$OUT/composer-runtime.json"
[ ! -s "$OUT/composer-env.txt" ] || { echo "COMPOSER_* reached the owner PHP process" >&2; cat "$OUT/composer-env.txt" >&2; exit 1; }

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
