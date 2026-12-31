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
"$AL" --version > "$OUT/offline-version.txt"
AGENT_LOOP_BIN="$AL" /bin/bash "$ROOT/tests/acceptance/demo-project.sh" "$PROJECT"
cd "$PROJECT"
# A vendored program is not trusted simply because no system PHP or CLI exists.
mkdir -p vendor/bin
printf '#!/bin/sh\ntouch "%s"\nexit 99\n' "$OUT/untrusted-executed" > vendor/bin/agent-loop
chmod +x vendor/bin/agent-loop
# The bundle uses its own PHP: none on PATH is run, and no php.ini of the caller is read.
printf '#!/bin/sh\ntouch "%s"\nexit 99\n' "$OUT/untrusted-php-executed" > vendor/bin/php
chmod +x vendor/bin/php
mkdir -p ../ini
printf '<?php file_put_contents("%s", "read");\n' "$OUT/caller-ini-read" > ../ini/prepend.php
printf 'auto_prepend_file=%s\n' "$PWD/../ini/prepend.php" > ../ini/php.ini
env PATH="$PROJECT/vendor/bin:$PATH" PHPRC="$PWD/../ini" PHP_INI_SCAN_DIR="$PWD/../ini" "$AL" board summary --format=json | jq -e '.type == "board-summary"' > /dev/null
[ ! -e "$OUT/untrusted-php-executed" ] && [ ! -e "$OUT/caller-ini-read" ]
# The bundled owner can follow a name, which needs the project map and the command that reads it.
mkdir -p src
printf '<?php\nnamespace Demo;\nfinal class Callee\n{\n}\n' > src/Callee.php
printf '<?php\nnamespace Demo;\nfinal class Caller\n{\n    public function make(): Callee { return new Callee(); }\n}\n' > src/Caller.php
git add src && git commit -qm src
"$AL" map build > "$OUT/map-build.txt" 2>&1
"$AL" map file-links src/Caller.php --format=json > "$OUT/owner-file-links.json"
jq -e '.type == "file_links" and .schema_version == "1.0" and ([.links[] | select(.text == "Callee") | .targets[].file] | unique) == ["src/Callee.php"]' "$OUT/owner-file-links.json"
# It finds a declaration by a part of its name in the same map, and writes nothing for that.
before="$(find .agent-loop -type f -exec sha256sum {} + | sort)"
"$AL" map symbols Calle --format=json > "$OUT/owner-symbols.json"
jq -e '.type == "symbol_matches" and .schema_version == "1.0" and [.symbols[] | [.name, .file, .line]] == [["Callee", "src/Callee.php", 3], ["Caller", "src/Caller.php", 3]]' "$OUT/owner-symbols.json"
[ "$before" = "$(find .agent-loop -type f -exec sha256sum {} + | sort)" ]
# An empty explicit configuration still uses the installed bundle by default.
: > "$OUT/empty.toml"
"$AL" board summary --format=json > "$OUT/owner-board-summary.json"
"$AL" board render --format=json > "$OUT/owner-board-render.json"
"$AL" workflow status --all --details --format=json > "$OUT/owner-workflow-status.json"
tree_hashes() {
    find . -type f -print0 | sort -z | xargs -0 sha256sum
}
git status --porcelain=v1 --untracked-files=all > "$OUT/before-status.txt"
tree_hashes > "$OUT/before-tree.sha256"
env PATH="$PROJECT/vendor/bin:$PATH" "$AW" --project "$PROJECT" --config "$OUT/empty.toml" --snapshot-json "$OUT/snapshot.json"
jq -e --arg exe "$AL" --arg unused "$PROJECT/vendor/bin/agent-loop" '
  .executable == $exe and .vendored_unused == $unused and ([.sources[].ok] | all)
' "$OUT/snapshot.json"
"$RT/runtime/php" -n "$ROOT/tests/acceptance/compare.php" "$OUT/snapshot.json" "$OUT/owner-board-summary.json" "$OUT/owner-board-render.json" "$OUT/owner-workflow-status.json"
for mode in board workflow code; do
    set -- "$AW" --demo --project "$PROJECT" --config "$OUT/empty.toml" --headless-mode "$mode"
    [ "$mode" != code ] || set -- "$@" --task src/Caller.php:5
    "$@" --screenshot "$OUT/$mode.png"
    [ "$(head -c 8 "$OUT/$mode.png" | od -An -tx1 | tr -d ' \n')" = 89504e470d0a1a0a ]
    [ "$(stat -c %s "$OUT/$mode.png")" -gt 20000 ]
done
git status --porcelain=v1 --untracked-files=all > "$OUT/after-status.txt"
cmp "$OUT/before-status.txt" "$OUT/after-status.txt"
tree_hashes > "$OUT/after-tree.sha256"
cmp "$OUT/before-tree.sha256" "$OUT/after-tree.sha256"
[ ! -e "$OUT/untrusted-executed" ] && [ ! -e "$OUT/untrusted-php-executed" ]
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
echo "PASS: the bundle works without PHP and network, the app shows what the bundled owner prints, no program of the project was run"
