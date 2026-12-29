#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PKG="$1"; OUT="$2"; PROJECT="$3"
RT="$PKG/agent-workspace-runtime"
AL="$RT/agent-loop"
AW="$PKG/agent-workspace"
if command -v php || command -v composer || command -v agent-loop; then
    echo "System PHP, Composer or Agent Loop unexpectedly available" >&2
    exit 1
fi
# Network namespace proof (no interfaces up); the namespace is created by the parent test.
cat /proc/net/dev > "$OUT/network-interfaces.txt"
ip -brief link > "$OUT/network-link.txt"
ip -o link show up > "$OUT/network-up.txt"
[ ! -s "$OUT/network-up.txt" ] || { echo "network interface is up" >&2; exit 1; }
printf '%s\n' "$PATH" > "$OUT/project-path.txt"
"$AL" --workspace-runtime-info > "$OUT/offline-runtime.json"
jq -e --arg bin "$RT/php" '.source == "bundled" and .php_binary == $bin' "$OUT/offline-runtime.json"
AGENT_LOOP_BIN="$AL" /bin/bash "$ROOT/tests/acceptance/demo-project.sh" "$PROJECT"
cd "$PROJECT"
# A vendored program is not trusted simply because no system PHP or CLI exists.
mkdir -p vendor/bin
printf '#!/bin/sh\ntouch "%s"\nexit 99\n' "$OUT/untrusted-executed" > vendor/bin/agent-loop
chmod +x vendor/bin/agent-loop
# A project-local PHP on an absolute PATH entry must not be executed either.
printf '#!/bin/sh\ntouch "%s"\nexit 99\n' "$OUT/untrusted-php-executed" > vendor/bin/php
chmod +x vendor/bin/php
env PATH="$PROJECT/vendor/bin:$PATH" "$AL" --workspace-runtime-info > "$OUT/untrusted-php-runtime.json"
jq -e --arg bin "$RT/php" '.source == "bundled" and .php_binary == $bin' "$OUT/untrusted-php-runtime.json"
[ ! -e "$OUT/untrusted-php-executed" ]
# The same guard must catch a symlink into the checkout from outside it.
shim="$(cd "$PROJECT/.." && pwd -P)/php-shim"
mkdir "$shim"
ln -s "$PROJECT/vendor/bin/php" "$shim/php"
[ "$(env PATH="$shim:$PATH" /bin/sh -c 'command -v php')" = "$shim/php" ]
env PATH="$shim:$PATH" "$AL" --workspace-runtime-info > "$OUT/untrusted-php-symlink-runtime.json"
jq -e --arg bin "$RT/php" '.source == "bundled" and .php_binary == $bin' "$OUT/untrusted-php-symlink-runtime.json"
[ ! -e "$OUT/untrusted-php-executed" ]
# A relative PATH entry is not an absolute system PHP; the launcher must not run it.
mkdir -p "$PROJECT/rel-php"
printf '#!/bin/sh\ntouch "%s"\nexit 99\n' "$OUT/relative-php-executed" > "$PROJECT/rel-php/php"
chmod +x "$PROJECT/rel-php/php"
(cd "$PROJECT" && env PATH="rel-php:$PATH" "$AL" --workspace-runtime-info > "$OUT/relative-php-runtime.json")
jq -e --arg bin "$RT/php" '.source == "bundled" and .php_binary == $bin' "$OUT/relative-php-runtime.json"
[ ! -e "$OUT/relative-php-executed" ]
# An empty explicit configuration still uses the installed bundle by default.
: > "$OUT/empty.toml"
"$AL" board summary --format=json > "$OUT/owner-board-summary.json"
"$AL" board render --format=json > "$OUT/owner-board-render.json"
"$AL" workflow status --all --format=json > "$OUT/owner-workflow-status.json"
tree_hashes() {
    find . -type f -print0 | sort -z | xargs -0 sha256sum
}
git status --porcelain=v1 --untracked-files=all > "$OUT/before-status.txt"
tree_hashes > "$OUT/before-tree.sha256"
env PATH="$PROJECT/vendor/bin:$PATH" "$AW" --project "$PROJECT" --config "$OUT/empty.toml" --snapshot-json "$OUT/snapshot.json"
jq -e --arg exe "$AL" --arg unused "$PROJECT/vendor/bin/agent-loop" '
  .executable == $exe and .vendored_unused == $unused and ([.sources[].ok] | all)
' "$OUT/snapshot.json"
"$RT/php" -n "$ROOT/tests/acceptance/compare.php" "$OUT/snapshot.json" "$OUT/owner-board-summary.json" "$OUT/owner-board-render.json" "$OUT/owner-workflow-status.json"
for mode in board workflow; do
    "$AW" --demo --project "$PROJECT" --config "$OUT/empty.toml" --headless-mode "$mode" --screenshot "$OUT/$mode.png"
    [ "$(head -c 8 "$OUT/$mode.png" | od -An -tx1 | tr -d ' \n')" = 89504e470d0a1a0a ]
    [ "$(stat -c %s "$OUT/$mode.png")" -gt 20000 ]
done
git status --porcelain=v1 --untracked-files=all > "$OUT/after-status.txt"
cmp "$OUT/before-status.txt" "$OUT/after-status.txt"
tree_hashes > "$OUT/after-tree.sha256"
cmp "$OUT/before-tree.sha256" "$OUT/after-tree.sha256"
[ ! -e "$OUT/untrusted-executed" ] && [ ! -e "$OUT/untrusted-php-executed" ] && [ ! -e "$OUT/relative-php-executed" ]
# The app's owner runtime did not put PHP on the project's PATH. Check a child of
# the staged app: a parent-shell `command -v php` cannot see a PATH the app sets
# only for its own terminal.
"$AW" --project "$PROJECT" --config "$OUT/empty.toml" \
    --cmd "printf '%s\n' \"\$PATH\" > '$OUT/child-path.txt'; if command -v php > /dev/null; then echo leaked > '$OUT/child-php.txt'; fi" \
    --screenshot "$OUT/cmd-path.png"
[ -s "$OUT/child-path.txt" ] || { echo "the app terminal did not record PATH" >&2; exit 1; }
if [ -e "$OUT/child-php.txt" ] || grep -F "$RT" "$OUT/child-path.txt" > /dev/null; then
    echo "PHP leaked onto the project PATH" >&2
    exit 1
fi
echo "PASS: portable workflow, owner-equivalent native snapshot, native screenshots, untrusted executable not run"
