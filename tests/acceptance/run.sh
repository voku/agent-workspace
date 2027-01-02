#!/usr/bin/env bash
# Acceptance checks for agent-workspace v1 against a real Agent Loop project built with the owner CLI.
#
# usage: tests/acceptance/run.sh [output-dir]
#
#   AW_BIN                        the built app                 (default: build/agent-workspace)
#   AGENT_LOOP_BIN or AGENT_LOOP  the owner CLI                 (default: packages/agent-loop/bin/agent-loop)
#   AW_ACCEPTANCE_OUT             output directory when no argument is given (default: build/acceptance)
#   AW_ACCEPTANCE_REQUIRE_NETNS=1 fail, instead of skip, when no network namespace can be created
#   AW_ACCEPTANCE_REQUIRE_BLOOD=1 fail, instead of skip, when `blood` is not on PATH for the PTY tests
#   AW_ACCEPTANCE_REQUIRE_DISPLAY=1 fail, instead of skip, when the persistence checks cannot open a window
#                                 (they need Xvfb, xdotool, tmux and ImageMagick's import and convert)
#   AW_BLOOD_TEST_LOG             output of a full `blood test app`, which AC-03 is checked against
#
# Prints one PASS, FAIL or SKIP line per check and exits 1 when any check failed. Screenshots, the JSON that
# was compared, tree manifests and logs are written to the output directory; results.tsv has the table.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
HERE="$ROOT/tests/acceptance"
OUT="${1:-${AW_ACCEPTANCE_OUT:-$ROOT/build/acceptance}}"
AW="${AW_BIN:-$ROOT/build/agent-workspace}"
AL="${AGENT_LOOP_BIN:-${AGENT_LOOP:-$ROOT/packages/agent-loop/bin/agent-loop}}"

mkdir -p "$OUT"
OUT="$(cd "$OUT" && pwd)"
mkdir -p "$OUT/screenshots" "$OUT/json" "$OUT/logs" "$OUT/trees"
: > "$OUT/results.tsv"

for tool in php jq git readelf sha256sum; do
  command -v "$tool" > /dev/null || { echo "run.sh: $tool is not installed" >&2; exit 2; }
done
[ -x "$AW" ] || { echo "run.sh: app binary not found at $AW (build it, or set AW_BIN)" >&2; exit 2; }
[ -e "$AL" ] || { echo "run.sh: agent-loop not found at $AL (set AGENT_LOOP_BIN)" >&2; exit 2; }
AW="$(cd "$(dirname "$AW")" && pwd)/$(basename "$AW")"
AL="$(cd "$(dirname "$AL")" && pwd)/$(basename "$AL")"
export AGENT_LOOP_BIN="$AL"

WORK="$(mktemp -d "${TMPDIR:-/tmp}/aw-acceptance.XXXXXX")"
source "$HERE/persistence.sh"
trap 'ps_display_stop; rm -rf "$WORK"' EXIT
P="$WORK/demo"

failed=0
pass() { printf 'PASS  %-6s %s\n' "$1" "$2"; printf '%s\tPASS\t%s\n' "$1" "$2" >> "$OUT/results.tsv"; }
fail() { printf 'FAIL  %-6s %s\n' "$1" "$2"; printf '%s\tFAIL\t%s\n' "$1" "$2" >> "$OUT/results.tsv"; failed=1; }
skip() { printf 'SKIP  %-6s %s\n' "$1" "$2"; printf '%s\tSKIP\t%s\n' "$1" "$2" >> "$OUT/results.tsv"; }
# check <criterion> <description> <command...>: the command's output goes to a log named after the check.
checks=0
check() {
  local id="$1" what="$2"; shift 2
  checks=$((checks + 1))
  local log; log="$OUT/logs/$(printf '%02d' "$checks")-$id.log"
  if "$@" > "$log" 2>&1; then pass "$id" "$what"; else fail "$id" "$what (see logs/$(basename "$log"))"; fi
}

# none_match <grep-args...>: succeed only when grep finds nothing. Exit 1 from grep is "no match".
# Any other grep status is a tool failure, so a missing file cannot look like a clean negative check.
none_match() {
  local status=0
  grep "$@" || status=$?
  if [ "$status" -eq 1 ]; then
    return 0
  fi
  if [ "$status" -eq 0 ]; then
    return 1
  fi
  echo "grep failed with status $status" >&2
  return 1
}

# ---- helpers ---------------------------------------------------------------------------------------------

# A config file that names the executable the app runs as "agent-loop".
config_for() { printf 'agent_loop_bin = "%s"\n' "$2" > "$1"; }

# snapshot <project> <config> <out.json> [board]: one read of the project through the app.
snapshot() { "$AW" --project "$1" --config "$2" --snapshot-json "$3" ${4:+--board "$4"}; }

# shot <project> <config> <board|workflow|evidence|code|overview|changes> <out.png> [task]
shot() { "$AW" --demo --project "$1" --config "$2" --headless-mode "$3" --screenshot "$4" ${5:+--task "$5"}; }

is_png() {
  [ -f "$1" ] || { echo "$1 is missing"; return 1; }
  [ "$(head -c 8 "$1" | od -An -tx1 | tr -d ' \n')" = "89504e470d0a1a0a" ] || { echo "$1 is not a PNG"; return 1; }
  [ "$(stat -c %s "$1")" -gt 20000 ] || { echo "$1 is smaller than 20 kB"; return 1; }
}

# How many pixels have the ground of an error block or of the notice that something could not be read, in the dark
# theme. The ground of a card that waits for the person is close to the second one, so nearly only the colour itself counts.
error_pixels() {
  echo "$(($(PS_FUZZ="1%" colour_pixels "$1" "rgb(74,60,65)") + $(PS_FUZZ="1%" colour_pixels "$1" "rgb(74,68,57)")))"
}

# How many pixels have the ink of the headline of an error, in the dark theme.
headline_pixels() { PS_FUZZ="1%" colour_pixels "$1" "rgb(255,164,172)"; }

# The owner's own answers, straight from the CLI, for the comparison.
owner_json() {
  local dir="$1" prefix="$2" board="${3:-}"
  (cd "$dir" && "$AL" board summary --format=json ${board:+--board="$board"}) > "$prefix-board-summary.json"
  (cd "$dir" && "$AL" board render --format=json ${board:+--board="$board"}) > "$prefix-board-render.json"
  # agent-loop up to 0.28 refuses --details here and prints everything without it.
  (cd "$dir" && { "$AL" workflow status --all --details --format=json > "$prefix-workflow-status.json" || "$AL" workflow status --all --format=json > "$prefix-workflow-status.json"; })
}

# snapshot + owner documents + comparison, all kept under json/<name>-*.
compare_with_owner() {
  local name="$1" dir="$2" board="${3:-}"
  snapshot "$dir" "$WORK/real.toml" "$OUT/json/$name-snapshot.json" "$board"
  owner_json "$dir" "$OUT/json/$name-owner" "$board"
  php "$HERE/compare.php" "$OUT/json/$name-snapshot.json" "$OUT/json/$name-owner-board-summary.json" \
    "$OUT/json/$name-owner-board-render.json" "$OUT/json/$name-owner-workflow-status.json"
}

# Every path of the tree, .git included, with type and mode, size, mtime and content hash.
tree_manifest() {
  (
    cd "$1"
    find . -print0 | sort -z | xargs -0 stat --printf '%n\t%f\t%s\t%Y\n'
    find . -type f -print0 | sort -z | xargs -0 sha256sum
  ) > "$2"
}

same_tree() { diff -u "$1" "$2"; }

# all_kinds <snapshot.json> <kind>: every source failed with that kind, nothing is shown as a board or workflow.
all_failed_as() {
  jq -e --arg kind "$2" '
    ([.sources[] | (.ok == false and .failure.kind == $kind)] | all)
    and (.board.lanes == []) and (.board.total_cards == null) and (.workflow == null)' "$1" > /dev/null \
    || { echo "expected every source to fail as $2 with no board and no workflow:"; jq '.sources, .board, .workflow' "$1"; return 1; }
}

# Runs a command without any network, in a new network namespace.
netless_mode=""
if unshare -n true 2> /dev/null; then netless_mode="unshare"
elif unshare -rn true 2> /dev/null; then netless_mode="userns"
elif command -v sudo > /dev/null && sudo -n unshare -n true 2> /dev/null; then netless_mode="sudo"
fi
netless() {
  case "$netless_mode" in
    unshare) unshare -n -- "$@" ;;
    userns) unshare -rn -- "$@" ;;
    sudo) sudo -n unshare -n -- sudo -n -u "#$(id -u)" env PATH="$PATH" HOME="$HOME" "$@" ;;
    *) return 1 ;;
  esac
}

# ---- the project -----------------------------------------------------------------------------------------

echo "app:        $AW"
echo "agent-loop: $AL ($("$AL" --version 2> /dev/null | head -n 1 || true))"
echo "output:     $OUT"
bash "$HERE/demo-project.sh" "$P" > "$OUT/logs/00-demo-project.log" 2>&1 \
  || { echo "run.sh: could not build the demo project (see $OUT/logs/00-demo-project.log)" >&2; exit 2; }
config_for "$WORK/real.toml" "$AL"
tree_manifest "$P" "$OUT/trees/1-before-reading.txt"

# ---- AC-02: split terminal screenshot --------------------------------------------------------------------

ac02() {
  "$AW" --demo --headless-mode splits --screenshot "$OUT/screenshots/ac02-splits.png" && is_png "$OUT/screenshots/ac02-splits.png"
}
check AC-02 "split panes render (screenshots/ac02-splits.png)" ac02

# ---- AC-07: the native board and workflow are the owner's projection --------------------------------------

check AC-07 "lanes, lane order, cards per lane and workflow groups equal the owner's JSON" compare_with_owner ac07 "$P"
# The comparison itself: one wrong value in the snapshot has to be reported, or a PASS above would mean little.
ac07_comparison_notices() {
  local edit status missed=0
  while IFS= read -r edit; do
    jq "$edit" "$OUT/json/ac07-snapshot.json" > "$WORK/mutated.json" || return 1
    ! cmp -s <(jq -S . "$OUT/json/ac07-snapshot.json") <(jq -S . "$WORK/mutated.json") || { echo "changes nothing: $edit"; missed=1; continue; }
    # A comparison that breaks has noticed nothing: it has to end with 1 and name the difference.
    status=0
    php "$HERE/compare.php" "$WORK/mutated.json" "$OUT/json/ac07-owner-board-summary.json" \
      "$OUT/json/ac07-owner-board-render.json" "$OUT/json/ac07-owner-workflow-status.json" > "$WORK/mutated.txt" 2>&1 || status=$?
    cat "$WORK/mutated.txt"
    if [ "$status" -ne 1 ] || ! grep -q '^DIFF' "$WORK/mutated.txt"; then
      echo "not noticed (exit $status): $edit"; missed=1
    fi
  done <<'EDITS'
.board.lanes |= reverse
.board.lanes[0].count += 1
.board.lanes[0].in_summary = false
.board.lanes[0].cards = []
.board.lanes[0].cards[0].title = "x"
(.workflow.groups[] | select(.key == "human_decision").label) = "Done"
.workflow.groups[0].tasks[0].run_id = "x"
.workflow.groups[0].tasks[0].contract_revision = 99
.workflow.groups[0].tasks[0].lane = "x"
.workflow.groups[0].tasks[0].human_decision.action = "x"
(.workflow.groups[].tasks[] | select(.blockers != []).blockers) = []
(.workflow.groups[].tasks[] | select(.disagreements != []).disagreements[0].message) = "x"
(.workflow.groups[].tasks[] | select(.claim_actor != null).claim_actor) = "x"
.workflow.groups[0].tasks[0].sessions = [{"session_id": "x", "status": "open"}]
.workflow.unreadable_sources = [{"source": "x", "error": "x"}]
EDITS
  return "$missed"
}
check AC-07 "the comparison reports each of 15 single wrong values in the snapshot" ac07_comparison_notices
ac07_shots() {
  shot "$P" "$WORK/real.toml" board "$OUT/screenshots/ac07-board.png" && is_png "$OUT/screenshots/ac07-board.png" \
    && shot "$P" "$WORK/real.toml" workflow "$OUT/screenshots/ac07-workflow.png" && is_png "$OUT/screenshots/ac07-workflow.png"
}
check AC-07 "board and workflow render from the real project (screenshots/ac07-*.png)" ac07_shots
ac07_decision() {
  jq -e '
    (.workflow.groups[] | select(.key == "human_decision") | .label == "Needs you" and ([.tasks[].task_id] | index("DEMO-2") != null))
    and ([.board.lanes[].cards[] | select(.id == "DEMO-2") | .workflow_group] == ["human_decision"])' \
    "$OUT/json/ac07-snapshot.json"
}
check AC-07 "the Contract waiting for approval is listed under 'Needs you'" ac07_decision

# ---- AC-16: the left overview is the same owner JSON, drawn beside the terminal ---------------------------

ac16_overview() {
  shot "$P" "$WORK/real.toml" overview "$OUT/screenshots/ac16-overview.png" && is_png "$OUT/screenshots/ac16-overview.png" \
    && compare_with_owner ac16 "$P"
}
check AC-16 "overview renders from the real project and the snapshot still matches the three owner JSON documents (screenshots/ac16-overview.png)" ac16_overview
ac16_attention() {
  jq -e '
    (.workflow.groups[] | select(.key == "human_decision") | [.tasks[].task_id] | index("DEMO-2") != null)' \
    "$OUT/json/ac16-snapshot.json"
}
check AC-16 "the snapshot the overview reads still lists the Contract waiting for approval" ac16_attention

# ---- AC-30: which agent needs you, from the list Claude Code prints ----------------------------------------

# A stand-in for `claude` that notes how it was called and prints $WORK/agents.json.
mkdir -p "$WORK/agents-bin" "$WORK/agents-home"
printf '#!/bin/sh\n{ pwd -P; printf "%%s\\n" "$@"; } > "%s/agents-call"\ncat "%s/agents.json"\n' "$WORK" "$WORK" > "$WORK/agents-bin/claude"
chmod +x "$WORK/agents-bin/claude"
agents_shot() { HOME="$WORK/agents-home" PATH="$WORK/agents-bin:$PATH" shot "$P" "$WORK/real.toml" overview "$1" && is_png "$1"; }
# How many pixels of the bar have the ground of the hint. A task that waits has nearly that colour in the overview.
hint_pixels() {
  convert "$1" -crop x100+0+0 +repage "$WORK/bar.png"
  PS_FUZZ="3%" colour_pixels "$WORK/bar.png" "rgb(74,68,57)"
}

ac30_agents() {
  local hinted
  echo '[{"pid":1,"cwd":"/work/shop","kind":"interactive","startedAt":1,"name":"Checkout","status":"waiting","waitingFor":"permission prompt"},{"id":"3f2a","cwd":"/work/shop","kind":"background","startedAt":2,"state":"working"}]' > "$WORK/agents.json"
  agents_shot "$OUT/screenshots/ac30-agents.png" || return 1
  [ "$(cat "$WORK/agents-call")" = "$(printf '%s\nagents\n--json\n--all' "$(cd "$WORK/agents-home" && pwd -P)")" ] || { echo "claude was called differently:"; cat "$WORK/agents-call"; return 1; }
  hinted="$(hint_pixels "$OUT/screenshots/ac30-agents.png")"
  echo "$hinted pixels of the hint"
  echo "$hinted" > "$WORK/agents-hinted"
  [ "$hinted" -gt 2000 ]
}
check AC-30 "an agent that waits is named in the bar and the overview, from 'claude agents --json --all' run in the home directory (screenshots/ac30-agents.png)" ac30_agents
ac30_quiet() {
  local hinted
  echo 'Please log in' > "$WORK/agents.json"
  agents_shot "$OUT/screenshots/ac30-unreadable.png" || return 1
  hinted="$(hint_pixels "$OUT/screenshots/ac30-unreadable.png")"
  # The numbers at the views have the same ground, and they are there with and without the hint.
  [ "$(( $(cat "$WORK/agents-hinted") - hinted ))" -gt 2000 ] || { echo "$hinted pixels of a hint without a readable list"; return 1; }
  ! cmp -s "$OUT/screenshots/ac16-overview.png" "$OUT/screenshots/ac30-unreadable.png" || { echo "a list that cannot be read is not reported"; return 1; }
}
check AC-30 "a list that cannot be read is reported and claims no waiting agent (screenshots/ac30-unreadable.png)" ac30_quiet

# ---- AC-17: the Evidence view of a task, drawn from the owner's two per-task reads ------------------------

ac17_evidence() {
  local task pixels
  for task in DEMO-2 DEMO-3; do
    shot "$P" "$WORK/real.toml" evidence "$OUT/screenshots/ac17-evidence-$task.png" "$task" && is_png "$OUT/screenshots/ac17-evidence-$task.png" || return 1
    # Neither task has a finding or a failed check, so the red of an error text can only be a failed read.
    pixels="$(PS_FUZZ="4%" colour_pixels "$OUT/screenshots/ac17-evidence-$task.png" "rgb(255,164,172)")" || return 1
    [ "$pixels" -eq 0 ] || { echo "$task: an owner read failed ($pixels pixels of an error text)"; return 1; }
  done
}
if command -v convert > /dev/null; then
  check AC-17 "the evidence of a waiting and of an approved task renders without a failed read (screenshots/ac17-evidence-*.png)" ac17_evidence
else
  skip AC-17 "not installed: convert"
fi

# ---- AC-10 (first half): everything read so far left the project untouched --------------------------------

ac10_reads() {
  local i
  for i in 1 2 3; do snapshot "$P" "$WORK/real.toml" "$WORK/again-$i.json" || return 1; done
  tree_manifest "$P" "$OUT/trees/2-after-reading.txt"
  same_tree "$OUT/trees/1-before-reading.txt" "$OUT/trees/2-after-reading.txt"
}
check AC-10 "fetches and screenshots so far changed no path, mode, size, mtime or content, .git included" ac10_reads

# ---- AC-14: a successful exit is not a passed gate --------------------------------------------------------

printf '#!/bin/sh\nexit 0\n' > "$WORK/stub-silent"
printf '#!/bin/sh\necho "All checks passed. Approved."\nexit 0\n' > "$WORK/stub-cheerful"
printf '#!/bin/sh\necho %s\nexit 0\n' "'{\"ok\": true, \"status\": \"approved\", \"groups\": {\"completed\": [\"DEMO-2\"]}}'" > "$WORK/stub-lying"
chmod +x "$WORK"/stub-*
for name in silent cheerful lying; do config_for "$WORK/$name.toml" "$WORK/stub-$name"; done

ac14_exit0() {
  snapshot "$P" "$WORK/silent.toml" "$OUT/json/ac14-exit0-silent.json" && all_failed_as "$OUT/json/ac14-exit0-silent.json" invalid_json \
    && snapshot "$P" "$WORK/cheerful.toml" "$OUT/json/ac14-exit0-text.json" && all_failed_as "$OUT/json/ac14-exit0-text.json" invalid_json \
    && jq -e '[.sources[] | .exit == "code" and .exit_value == 0] | all' "$OUT/json/ac14-exit0-text.json"
}
check AC-14 "an owner command that exits 0 without valid JSON gives failed sources and no board" ac14_exit0
ac14_lying() {
  snapshot "$P" "$WORK/lying.toml" "$OUT/json/ac14-exit0-wrong-document.json"
  jq -e '
    ([.sources[] | .ok == false and (.failure.kind == "unsupported_schema" or .failure.kind == "unexpected_shape")] | all)
    and (.board.lanes == []) and (.workflow == null)' "$OUT/json/ac14-exit0-wrong-document.json"
}
check AC-14 "exit 0 with JSON that is not the owner's versioned document is rejected, not shown" ac14_lying
ac14_terminal() {
  # A command in the app's own terminal, in the project directory, that claims success and exits 0.
  "$AW" --project "$P" --cmd "pwd > '$WORK/terminal-cwd.txt'; echo 'DEMO-2 approved, all gates passed'; exit 0" \
    --screenshot "$OUT/screenshots/ac14-terminal-exit0.png" || return 1
  [ "$(cat "$WORK/terminal-cwd.txt")" = "$(cd "$P" && pwd -P)" ] || { echo "the terminal did not run in the project"; return 1; }
  snapshot "$P" "$WORK/real.toml" "$OUT/json/ac14-after-terminal-snapshot.json"
  jq -e '
    [.workflow.groups[] | select(.key == "human_decision") | .tasks[] | select(.task_id == "DEMO-2")
      | .next_action_kind == "decision_required" and .human_decision.type == "contract_approval"] == [true]' \
    "$OUT/json/ac14-after-terminal-snapshot.json" || return 1
  jq -e '[.workflow.groups[] | select(.key != "human_decision") | .tasks[].task_id] | index("DEMO-2") == null' \
    "$OUT/json/ac14-after-terminal-snapshot.json" || return 1
  tree_manifest "$P" "$OUT/trees/3-after-terminal-command.txt"
  same_tree "$OUT/trees/1-before-reading.txt" "$OUT/trees/3-after-terminal-command.txt"
}
check AC-14 "after a terminal command exits 0 the pending approval is still under 'Needs you' and the project is unchanged" ac14_terminal

# ---- AC-08: changes made outside the app appear on the next read ------------------------------------------

ac08() {
  (cd "$P" && "$AL" board card create DEMO-7 --title="Created outside the app" --lane=BACKLOG > /dev/null \
    && "$AL" board card move DEMO-5 --to=READY > /dev/null) || return 1
  compare_with_owner ac08 "$P" || return 1
  jq -e '
    ([.board.lanes[] | select(.lane == "BACKLOG") | .cards[].id] | index("DEMO-7") != null)
    and ([.board.lanes[] | select(.lane == "READY") | .cards[].id] | index("DEMO-5") != null)
    and ([.board.lanes[] | select(.lane == "BLOCKED") | .cards[].id] | index("DEMO-5") == null)' \
    "$OUT/json/ac08-snapshot.json" || return 1
  # The earlier read did not have them, so this is a new read and not a remembered one.
  jq -e '[.board.lanes[].cards[].id] | index("DEMO-7") == null' "$OUT/json/ac07-snapshot.json" || return 1
  shot "$P" "$WORK/real.toml" board "$OUT/screenshots/ac08-board-after-external-change.png" \
    && is_png "$OUT/screenshots/ac08-board-after-external-change.png"
}
check AC-08 "a card created and a card moved with the owner CLI are in the next read, again equal to the owner" ac08

ac10_after_change() {
  tree_manifest "$P" "$OUT/trees/4-after-owner-change.txt"
  snapshot "$P" "$WORK/real.toml" "$WORK/again-4.json" || return 1
  shot "$P" "$WORK/real.toml" workflow "$OUT/screenshots/ac08-workflow-after-external-change.png" || return 1
  tree_manifest "$P" "$OUT/trees/5-after-reading-again.txt"
  same_tree "$OUT/trees/4-after-owner-change.txt" "$OUT/trees/5-after-reading-again.txt"
}
check AC-10 "reading the project with uncommitted owner changes leaves it untouched too" ac10_after_change

# ---- AC-09: invalid JSON and unsupported schemas fail visibly ---------------------------------------------

printf '#!/bin/sh\necho "<<< this is not JSON >>>"\n' > "$WORK/stub-garbage"
printf '#!/bin/sh\necho "{\\"schemaVersion\\": 1, \\"type\\": \\"board-su"\n' > "$WORK/stub-truncated"
printf '#!/bin/sh\necho "boom" >&2\nexit 3\n' > "$WORK/stub-exit3"
# The owner's real documents with only the schema version raised.
jq '.schemaVersion = 2' "$OUT/json/ac08-owner-board-summary.json" > "$WORK/v2-summary.json"
jq '.schemaVersion = 2' "$OUT/json/ac08-owner-board-render.json" > "$WORK/v2-render.json"
jq '.schema_version = "2.0"' "$OUT/json/ac08-owner-workflow-status.json" > "$WORK/v2-status.json"
cat > "$WORK/stub-schema2" << STUB
#!/bin/sh
case "\$1 \$2" in
  "board summary") cat "$WORK/v2-summary.json" ;;
  "board render") cat "$WORK/v2-render.json" ;;
  "workflow status") cat "$WORK/v2-status.json" ;;
  "learn overview") echo '{"schema_version":"2.0","counts":{},"records":[]}' ;;
  *) exit 64 ;;
esac
STUB
# The real owner for everything except `board render`.
cat > "$WORK/stub-one-bad" << STUB
#!/bin/sh
if [ "\$1 \$2" = "board render" ]; then echo "not json"; exit 0; fi
exec "$AL" "\$@"
STUB
chmod +x "$WORK"/stub-*
for name in garbage truncated exit3 schema2 one-bad; do config_for "$WORK/$name.toml" "$WORK/stub-$name"; done
config_for "$WORK/missing.toml" "$WORK/no-such-agent-loop"

ac09_invalid_json() {
  snapshot "$P" "$WORK/garbage.toml" "$OUT/json/ac09-invalid-json.json" && all_failed_as "$OUT/json/ac09-invalid-json.json" invalid_json \
    && snapshot "$P" "$WORK/truncated.toml" "$OUT/json/ac09-truncated-json.json" && all_failed_as "$OUT/json/ac09-truncated-json.json" invalid_json \
    && jq -e '[.sources[] | .failure.message | length > 0] | all' "$OUT/json/ac09-invalid-json.json"
}
check AC-09 "invalid and truncated JSON: every source fails as invalid_json, no board is shown" ac09_invalid_json
ac09_schema() {
  snapshot "$P" "$WORK/schema2.toml" "$OUT/json/ac09-unsupported-schema.json" \
    && all_failed_as "$OUT/json/ac09-unsupported-schema.json" unsupported_schema
}
check AC-09 "the owner's documents with schema version 2: every source fails as unsupported_schema" ac09_schema
ac09_exit() {
  snapshot "$P" "$WORK/exit3.toml" "$OUT/json/ac09-exit-3.json" \
    && jq -e '[.sources[] | .ok == false and .exit_value == 3 and (.stderr | contains("boom"))] | all' "$OUT/json/ac09-exit-3.json" \
    && snapshot "$P" "$WORK/missing.toml" "$OUT/json/ac09-launch-failed.json" \
    && all_failed_as "$OUT/json/ac09-launch-failed.json" launch_failed
}
check AC-09 "a non-zero exit and a missing executable are reported per source with exit code and stderr" ac09_exit
ac09_one_bad() {
  snapshot "$P" "$WORK/one-bad.toml" "$OUT/json/ac09-one-source-bad.json"
  jq -e '
    .sources.board_summary.ok and .sources.workflow_status.ok
    and (.sources.board_render.ok == false) and (.sources.board_render.failure.kind == "invalid_json")
    and ([.board.lanes[].lane] | length > 0) and ([.board.lanes[].cards[]] == [])
    and (.workflow.groups | length > 0)' "$OUT/json/ac09-one-source-bad.json"
}
check AC-09 "one failing source is reported and does not hide the two that are fine" ac09_one_bad
ac09_owner_error() {
  cp -a "$P" "$WORK/bad-config"
  printf '{"projectPrefix": "DEMO", "lanes": "nope"' > "$WORK/bad-config/.agent-loop/todo/kanban.config.json"
  snapshot "$WORK/bad-config" "$WORK/real.toml" "$OUT/json/ac09-corrupted-kanban-config.json"
  jq -e '
    ([.sources.board_summary, .sources.board_render
      | .ok == false and .failure.kind == "owner_error" and (.failure.owner_message | length > 0) and .exit_value != 0] | all)
    and (.board.lanes == [])' "$OUT/json/ac09-corrupted-kanban-config.json"
}
check AC-09 "a corrupted kanban.config.json: the owner's own error is shown, the board is not guessed" ac09_owner_error
ac09_shots() {
  local name
  for name in garbage schema2 missing one-bad; do
    shot "$P" "$WORK/$name.toml" board "$OUT/screenshots/ac09-$name-board.png" && is_png "$OUT/screenshots/ac09-$name-board.png" || return 1
  done
  shot "$P" "$WORK/schema2.toml" workflow "$OUT/screenshots/ac09-schema2-workflow.png" || return 1
  shot "$WORK/bad-config" "$WORK/real.toml" board "$OUT/screenshots/ac09-corrupted-kanban-config-board.png" || return 1
  shot "$WORK/bad-config" "$WORK/real.toml" workflow "$OUT/screenshots/ac09-corrupted-kanban-config-workflow.png" || return 1
  # A failed read must not look like the healthy board: the red error block fills far more of the picture than
  # the few red details a healthy board has.
  command -v convert > /dev/null || { echo "ImageMagick (convert) is needed to look at the screenshots"; return 1; }
  local good red
  good="$(error_pixels "$OUT/screenshots/ac08-board-after-external-change.png")"
  echo "healthy board: $good pixels in the colour of an error block"
  for name in garbage schema2 missing one-bad; do
    red="$(error_pixels "$OUT/screenshots/ac09-$name-board.png")"
    echo "ac09-$name-board.png: $red"
    [ "$red" -gt 50000 ] && [ "$red" -gt $((good * 3)) ] || { echo "ac09-$name-board.png shows no error block"; return 1; }
  done
  # The owner's own error about the board is told once, in place of the lanes: a red headline without a ground.
  good="$(headline_pixels "$OUT/screenshots/ac08-board-after-external-change.png")"
  red="$(headline_pixels "$OUT/screenshots/ac09-corrupted-kanban-config-board.png")"
  echo "headline of an error: $red pixels, on the healthy board: $good"
  [ "$red" -gt 2000 ] && [ "$red" -gt $((good * 3)) ] || { echo "ac09-corrupted-kanban-config-board.png shows no error"; return 1; }
}
check AC-09 "each failure renders its own error state (screenshots/ac09-*.png)" ac09_shots

# ---- AC-15: native views, no HTML, WebView or HTTP server -------------------------------------------------

ac15_libs() {
  readelf -d "$AW" > "$OUT/logs/readelf-dynamic.txt"
  grep NEEDED "$OUT/logs/readelf-dynamic.txt" > "$OUT/logs/needed-libraries.txt"
  [ -s "$OUT/logs/needed-libraries.txt" ] || { echo "no NEEDED libraries found"; return 1; }
  none_match -Eiq 'webkit|webview|javascriptcore|gtk|libsoup|chromium|libcef|electron|qt[0-9]|nss3|microhttpd' "$OUT/logs/needed-libraries.txt"
}
check AC-15 "the binary links no WebView, browser, GTK or HTTP server library" ac15_libs
ac15_no_listener() {
  # Without listen, accept and bind the process cannot serve anything; socket and connect are what the
  # Wayland/X11 clients and the optional --ws terminal attach use.
  readelf --dyn-syms -W "$AW" | awk '$7 == "UND" { sub(/@.*/, "", $8); print $8 }' | sort -u > "$OUT/logs/imported-symbols.txt"
  [ -s "$OUT/logs/imported-symbols.txt" ] || { echo "no imported symbols found"; return 1; }
  none_match -Ex 'listen|accept|accept4|bind' "$OUT/logs/imported-symbols.txt"
}
check AC-15 "the binary imports no listen, accept or bind: it cannot be a server" ac15_no_listener
ac15_sources() {
  # The view code draws with pkg/ui only: no markup, no web view, no listener, in any file of the app.
  local sources="$OUT/logs/ac15-sources.txt"
  find "$ROOT/app" -name '*.blood' ! -name '*_tests.blood' | sort > "$sources"
  [ -s "$sources" ] || { echo "no app sources found"; return 1; }
  local files=()
  mapfile -t files < "$sources"
  none_match -En 'tcp_listen|unix_listen|\.listen\(|\.accept(_[a-z]+)?\(|serve_handler|std\.os\.accept|<html|<!DOCTYPE|text/html|WebView|webview' \
    "${files[@]}" \
    && none_match -En 'http\.|std\.sys\.Net|WebSocket' \
      "$ROOT/app/loop_model.blood" "$ROOT/app/loop_decode.blood" "$ROOT/app/loop_fetch.blood" "$ROOT/app/loop_view.blood"
}
if [ -d "$ROOT/app" ]; then
  check AC-15 "the app sources have no listener and no HTML; the files that read and draw the views use no network API" ac15_sources
else
  skip AC-15 "app sources not present next to this script"
fi
ac15_netless() {
  netless "$AW" --project "$P" --config "$WORK/real.toml" --snapshot-json "$OUT/json/ac15-no-network-snapshot.json" || return 1
  netless "$AW" --demo --project "$P" --config "$WORK/real.toml" --headless-mode board --screenshot "$OUT/screenshots/ac15-no-network-board.png" || return 1
  netless "$AW" --demo --project "$P" --config "$WORK/real.toml" --headless-mode workflow --screenshot "$OUT/screenshots/ac15-no-network-workflow.png" || return 1
  is_png "$OUT/screenshots/ac15-no-network-board.png" && is_png "$OUT/screenshots/ac15-no-network-workflow.png" || return 1
  owner_json "$P" "$OUT/json/ac15-owner"
  php "$HERE/compare.php" "$OUT/json/ac15-no-network-snapshot.json" "$OUT/json/ac15-owner-board-summary.json" \
    "$OUT/json/ac15-owner-board-render.json" "$OUT/json/ac15-owner-workflow-status.json"
}
if [ -n "$netless_mode" ]; then
  check AC-15 "board and workflow read and render in a network namespace with no interfaces up ($netless_mode)" ac15_netless
elif [ "${AW_ACCEPTANCE_REQUIRE_NETNS:-0}" = "1" ]; then
  fail AC-15 "no network namespace could be created (unshare -n, unshare -rn and sudo -n unshare -n all refused)"
else
  skip AC-15 "no-network run: no network namespace could be created here (unshare refused)"
fi

# ---- AC-11, AC-12, AC-13: persistent sessions, with a real window on a private X server -------------------

ps_unavailable() {
  if [ "${AW_ACCEPTANCE_REQUIRE_DISPLAY:-0}" = "1" ]; then
    fail AC-11 "not run: $1"
    fail AC-12 "not run: $1"
    fail AC-13 "not run: $1"
  else
    skip AC-11 "persistent session survives closing and reopening the app: $1"
    skip AC-12 "window, project and split layout restore: $1"
    skip AC-13 "Board and Workflow views restore after a restart: $1"
  fi
}
ps_missing="$(ps_missing_tools)"
if [ -n "$ps_missing" ]; then
  ps_unavailable "not installed: $ps_missing"
elif ! ps_display_start; then
  ps_unavailable "Xvfb did not start (see logs/xvfb.log)"
else
  check AC-11 "a process started in a pane keeps running when the app quits; the restarted app attaches to the same tmux session and shows its earlier output" ac11_session_survives
  check AC-12 "window size, two tabs, a dragged split and a nested split are back after a restart: same state file, same client sizes, same pane boxes on the screen" ac12_layout_restores
  check AC-13 "a window closed on Board or Workflow opens on that view again, the pane session is the same, and the project tree is unchanged" ac13_view_restores
  ps_display_stop
fi

# ---- AC-03 to AC-06: Blood tests --------------------------------------------------------------------------

ac_pty() {
  (cd "$ROOT" && BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "pty acceptance") 2>&1 | tee "$OUT/logs/blood-pty-acceptance.txt"
  grep -Eq 'executed=2 passed=2 failed=0 skipped=0 refused=0' "$OUT/logs/blood-pty-acceptance.txt"
}
if command -v blood > /dev/null && [ -f "$ROOT/app/pty_acceptance_tests.blood" ]; then
  check AC-04 "two panes with real PTYs execute independently (blood test app -k 'pty acceptance')" ac_pty
  if tail -n 1 "$OUT/results.tsv" | grep -q "PASS"; then
    pass AC-05 "a pane resize reaches the real PTY: the child's stty size is the pane's grid (same test run)"
    pass AC-06 "Ctrl+C reaches only the focused pane's subprocess (same test run)"
  else
    fail AC-05 "not shown: the PTY acceptance tests did not pass"
    fail AC-06 "not shown: the PTY acceptance tests did not pass"
  fi
elif [ "${AW_ACCEPTANCE_REQUIRE_BLOOD:-0}" = "1" ]; then
  fail AC-04 "blood is not on PATH, so app/pty_acceptance_tests.blood was not run"
else
  skip AC-04 "AC-04, AC-05, AC-06: blood is not on PATH; run: blood test app -k 'pty acceptance'"
fi

# ---- AC-18: a decision from the app is recorded by agent-loop, and a stale one is not ----------------------

# The Blood test sends the app's own commands. What counts here is what agent-loop reports afterwards.
ac18_decision() {
  local dir="$WORK/decision"
  cp -a "$P" "$dir"
  (cd "$dir" && "$AL" workflow report DEMO-2 --format json) | jq -e '.contract.status != "approved"' || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner acceptance") 2>&1 \
    | tee "$OUT/logs/blood-owner-acceptance.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-acceptance.txt" || return 1
  (cd "$dir" && "$AL" workflow report DEMO-2 --format json) > "$OUT/json/ac18-owner-report.json" || return 1
  jq -e '.contract.status == "approved" and .contract.approval.by == "Acceptance Person"' "$OUT/json/ac18-owner-report.json"
}

# The same for the board: the test creates a card, is refused a move of an outdated revision, and moves it to READY.
ac19_cards() {
  local dir="$WORK/cards"
  cp -a "$P" "$dir"
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner cards") 2>&1 \
    | tee "$OUT/logs/blood-owner-cards.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-cards.txt" || return 1
  (cd "$dir" && "$AL" board render --format=json) > "$OUT/json/ac19-owner-board.json" || return 1
  jq -e '[.. | objects | select(.title? == "--lane=DONE is only a title")] | length == 1 and .[0].lane == "READY"' "$OUT/json/ac19-owner-board.json"
}

# The test edits a card, then pauses, continues and abandons the task whose Run is opened here.
ac21_work() {
  local dir="$WORK/work"
  cp -a "$P" "$dir"
  (cd "$dir" && "$AL" enter DEMO-3 --format=json) | jq -e '.run_id != null' || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner work") 2>&1 \
    | tee "$OUT/logs/blood-owner-work.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-work.txt" || return 1
  (cd "$dir" && "$AL" board render --format=json) > "$OUT/json/ac21-owner-board.json" || return 1
  jq -e '[.. | objects | select(.title? == "In verification, still")] | length == 1 and (.[0].taskBrief | endswith("- one\n- two"))' "$OUT/json/ac21-owner-board.json" || return 1
  (cd "$dir" && "$AL" workflow status DEMO-3 --format=json) > "$OUT/json/ac21-owner-status.json" || return 1
  jq -e '.state == "retired" and .human_actions == {"pause": null, "abandon": null}' "$OUT/json/ac21-owner-status.json"
}

# The Changes panel shows the checkout: a changed file must change the picture, and reading must not touch the index.
ac20_changes() {
  local dir="$WORK/changes"
  cp -a "$P" "$dir"
  # Unchanged with a new time: what git would write its index for. `git status` would do so too, so it is not used here.
  touch -d 2020-01-01 "$dir/README.md"
  local before; before="$(sha256sum < "$dir/.git/index")"
  shot "$dir" "$WORK/real.toml" changes "$OUT/screenshots/ac20-before.png" && is_png "$OUT/screenshots/ac20-before.png" || return 1
  [ "$before" = "$(sha256sum < "$dir/.git/index")" ] || { echo "the first read changed the index"; return 1; }
  printf '# demo\n\nA second line.\nA third line.\n' > "$dir/README.md"
  shot "$dir" "$WORK/real.toml" changes "$OUT/screenshots/ac20-changes.png" && is_png "$OUT/screenshots/ac20-changes.png" || return 1
  [ "$before" = "$(sha256sum < "$dir/.git/index")" ] || { echo "the second read changed the index"; return 1; }
  ! cmp -s "$OUT/screenshots/ac20-before.png" "$OUT/screenshots/ac20-changes.png"
}

# The test archives the task whose Run is opened here and an idea, and brings the idea back.
ac23_archive() {
  local dir="$WORK/archive"
  cp -a "$P" "$dir"
  (cd "$dir" && "$AL" enter DEMO-3 --format=json) | jq -e '.run_id != null' || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner archive") 2>&1 \
    | tee "$OUT/logs/blood-owner-archive.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-archive.txt" || return 1
  (cd "$dir" && "$AL" board render --archived --format=json) > "$OUT/json/ac23-owner-archive.json" || return 1
  jq -e '[.cards[] | select(.id == "DEMO-3") | .archive] == [{"disposition": "completed", "by": "Demo Dev"}]' "$OUT/json/ac23-owner-archive.json" || return 1
  snapshot "$dir" "$WORK/real.toml" "$OUT/json/ac23-snapshot.json" || return 1
  jq -e --slurpfile owner "$OUT/json/ac23-owner-archive.json" \
    '.board.archive == [$owner[0].cards[] | {id, title, lane, disposition: .archive.disposition, by: .archive.by, revision}]' "$OUT/json/ac23-snapshot.json" || return 1
  shot "$dir" "$WORK/real.toml" archive "$OUT/screenshots/ac23-archive.png" && is_png "$OUT/screenshots/ac23-archive.png" || return 1
  # agent-loop ends the Run on the person's word, at its next command.
  (cd "$dir" && "$AL" finish DEMO-3 --format=json) > "$OUT/json/ac23-owner-finish.json"
  (cd "$dir" && "$AL" workflow status DEMO-3 --format=json) > "$OUT/json/ac23-owner-status.json" || return 1
  jq -e '.state == "retired"' "$OUT/json/ac23-owner-status.json"
}

# The history and the graph of a task with an open Run, as the app reads them, line by line against the owner's JSON.
ac24_history() {
  local dir="$WORK/history" read="$OUT/json/ac24-app.txt"
  cp -a "$P" "$dir"
  (cd "$dir" && "$AL" enter DEMO-3 --format=json) | jq -e '.run_id != null' || return 1
  (cd "$dir" && "$AL" workflow history DEMO-3 --format json) > "$OUT/json/ac24-owner-history.json" || return 1
  jq -e '.unreadable == [] and ([.events[].kind] | contains(["card_created", "contract_planned", "contract_approved", "run_started"]))' "$OUT/json/ac24-owner-history.json" || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" AW_OWNER_OUT="$read" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner history") 2>&1 \
    | tee "$OUT/logs/blood-owner-history.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-history.txt" || return 1
  jq -r '(.events[] | "event|\(.at // "-")|\(.owner)|\(.kind)|\(.title)|\(.by // "")|\(.detail // "")|\(.revision // "-")"),
    (.flow.stages[] | "stage|\(.id)|\(.status)|\(.review_round)"),
    (.flow as $f | range($f.routes | length) as $i | $f.routes[$i]
      | "route|\(.from)|\(.to // "-")|\(.outcome)|\(.human_only)|\([$f.transitions[].routes[] | select(. == $i)] | length)")' \
    "$OUT/json/ac24-owner-history.json" > "$OUT/json/ac24-owner.txt" || return 1
  diff "$OUT/json/ac24-owner.txt" "$read" || return 1
  shot "$dir" "$WORK/real.toml" evidence "$OUT/screenshots/ac24-evidence.png" DEMO-3 && is_png "$OUT/screenshots/ac24-evidence.png"
}

# The test writes the next revision of DEMO-2 and the first Contract of DEMO-1. Neither may be approved by that.
ac25_contract() {
  local dir="$WORK/contract"
  cp -a "$P" "$dir"
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner contract") 2>&1 \
    | tee "$OUT/logs/blood-owner-contract.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-contract.txt" || return 1
  (cd "$dir" && "$AL" workflow report DEMO-2 --format json) > "$OUT/json/ac25-owner-revised.json" || return 1
  jq -e '.contract.status != "approved" and .contract.approval.by == null and (.contract.acceptance_criteria | last) == "--goal=stays text; $(id)"' "$OUT/json/ac25-owner-revised.json" || return 1
  (cd "$dir" && "$AL" workflow report DEMO-1 --format json) > "$OUT/json/ac25-owner-first.json" || return 1
  jq -e '.contract.status != "approved" and .contract.revision == 1 and .contract.scope == ["README.md"]' "$OUT/json/ac25-owner-first.json" || return 1
  shot "$dir" "$WORK/real.toml" evidence "$OUT/screenshots/ac25-evidence.png" DEMO-2 && is_png "$OUT/screenshots/ac25-evidence.png"
}

# The list of the app against the owner's, then one Finding that the test confirms, first as it was not shown.
ac26_learning() {
  local dir="$WORK/learning" id
  cp -a "$P" "$dir"
  id="$(cd "$dir" && "$AL" learn capture --task DEMO-2 --by agent --observation "The check passed without running." --hypothesis "It was skipped." \
    --evidence "Log of the check" --scope README.md | jq -r .id)" || return 1
  (cd "$dir" && "$AL" learn overview --format json) > "$OUT/json/ac26-owner-overview.json" || return 1
  snapshot "$dir" "$WORK/real.toml" "$OUT/json/ac26-snapshot.json" || return 1
  jq -e --slurpfile owner "$OUT/json/ac26-owner-overview.json" --arg id "$id" \
    '.learning == [$owner[0].records[] | {kind, id, status, title, waiting_for}] and ([.learning[] | select(.id == $id) | .waiting_for] == ["check"])' "$OUT/json/ac26-snapshot.json" || return 1
  shot "$dir" "$WORK/real.toml" learning "$OUT/screenshots/ac26-learning.png" "$id" && is_png "$OUT/screenshots/ac26-learning.png" || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" AW_OWNER_FINDING="$id" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner learning") 2>&1 \
    | tee "$OUT/logs/blood-owner-learning.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-learning.txt" || return 1
  (cd "$dir" && "$AL" learn show "$id" --format json) > "$OUT/json/ac26-owner-record.json" || return 1
  jq -e '.status == "validated" and .record.validated_by == "Acceptance Person" and .record.validated_conclusion == "--status=stays text; $(id)"' "$OUT/json/ac26-owner-record.json"
}

# A file is shown with its links, read by the owner under test, and reading changes nothing in the checkout.
ac27_code() {
  local dir="$WORK/code" before
  cp -a "$P" "$dir"
  mkdir -p "$dir/src"
  printf '<?php\n\nfinal class Callee\n{\n    public static function make(): self { return new self(); }\n}\n' > "$dir/src/Callee.php"
  printf '<?php\n\nfinal class Caller\n{\n    public function run(): Callee { return Callee::make(); }\n}\n' > "$dir/src/Caller.php"
  (cd "$dir" && "$AL" map build) || return 1
  before="$(cd "$dir" && find . -type f -print0 | sort -z | xargs -0 sha256sum)"
  shot "$dir" "$WORK/real.toml" code "$OUT/screenshots/ac27-files.png" && is_png "$OUT/screenshots/ac27-files.png" || return 1
  shot "$dir" "$WORK/real.toml" code "$OUT/screenshots/ac27-code.png" src/Caller.php:5 && is_png "$OUT/screenshots/ac27-code.png" || return 1
  ! cmp -s "$OUT/screenshots/ac27-files.png" "$OUT/screenshots/ac27-code.png" || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_CODE="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner code") 2>&1 \
    | tee "$OUT/logs/blood-owner-code.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-code.txt" || return 1
  shot "$dir" "$WORK/real.toml" everywhere "$OUT/screenshots/ac27-everywhere.png" Calle && is_png "$OUT/screenshots/ac27-everywhere.png" || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_CODE="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner names") 2>&1 \
    | tee "$OUT/logs/blood-owner-names.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-names.txt" || return 1
  [ "$before" = "$(cd "$dir" && find . -type f -print0 | sort -z | xargs -0 sha256sum)" ] || { echo "reading changed the project"; return 1; }
}

# The test commits one changed and one new file while a Run is open, and leaves out what it did not choose.
ac28_commit() {
  local dir="$WORK/commit"
  cp -a "$P" "$dir"
  (cd "$dir" && "$AL" enter DEMO-3 --format=json) | jq -e '.run_id != null' || return 1
  (cd "$dir" && git init -q . && git config user.name "Demo Dev" && git config user.email demo@example.invalid && git config commit.gpgsign false \
    && git add -A && git commit -qm base && echo changed >> README.md && echo new > new.txt && echo other > other.txt) || return 1
  (cd "$dir" && "$AL" pipeline status --all --format=json) > "$OUT/json/ac28-owner-pipelines.json" || return 1
  jq -e '[.pipelines[] | select(.task_id == "DEMO-3") | .commit_authority.status] == ["denied"]' "$OUT/json/ac28-owner-pipelines.json" || return 1
  shot "$dir" "$WORK/real.toml" changes "$OUT/screenshots/ac28-changes.png" && is_png "$OUT/screenshots/ac28-changes.png" || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner commit") 2>&1 \
    | tee "$OUT/logs/blood-owner-commit.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-commit.txt" || return 1
  [ "$(git -C "$dir" show --format=%s:%an --name-only HEAD | sed '/^$/d' | paste -sd' ')" = "Commit from the app:Demo Dev README.md new.txt" ] || { git -C "$dir" show --stat HEAD; return 1; }
  [ "$(git -C "$dir" status --porcelain -- other.txt)" = "?? other.txt" ]
}

# A note written in the app is agent-loop's, and an analyzer that is no PHP tool is run and read like any other.
ac31_known() { (cd "$P" && "$AL" analyzers list --format=json) 2> /dev/null | jq -e '.schema_version == "1.0"' > /dev/null; }
ac31_notes() {
  local dir="$WORK/notes"
  cp -a "$P" "$dir"
  mkdir -p "$dir/web" && printf 'let a = 1;\nlet b = a;\n' > "$dir/web/cart.ts" || return 1
  jq '.analyzers = [{name: "words", command: ["printf", "web/cart.ts:1:5: error: Unknown word.\\n"]}]' "$dir/.agent-loop/init.json" > "$WORK/init.json" \
    && cp "$WORK/init.json" "$dir/.agent-loop/init.json" || return 1
  (cd "$dir" && git init -q . && git config user.name "Demo Dev" && git config user.email demo@example.invalid && git config commit.gpgsign false \
    && git add -A && git commit -qm base && echo 'let c = b;' >> web/cart.ts) || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner notes") 2>&1 \
    | tee "$OUT/logs/blood-owner-notes.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-notes.txt" || return 1
  (cd "$dir" && "$AL" line-notes list --format=json) > "$OUT/json/ac31-owner-notes.json" || return 1
  jq -e '[.notes[] | [.by, .text, .file, .current_line]] == [["Acceptance Person", "Remove this", "web/cart.ts", 2]]' "$OUT/json/ac31-owner-notes.json" || return 1
  # Notes and results stay out of Git.
  [ "$(git -C "$dir" status --porcelain)" = " M web/cart.ts" ] || { git -C "$dir" status --porcelain; return 1; }
  shot "$dir" "$WORK/real.toml" changes "$OUT/screenshots/ac31-changes.png" && is_png "$OUT/screenshots/ac31-changes.png"
}

# A project with a second board: each is shown as the owner prints it, and a board that does not exist is an error.
ac22_boards() {
  local dir="$WORK/boards" config=.agent-loop/todo/kanban.config.json
  cp -a "$P" "$dir"
  mkdir -p "$dir/.agent-loop/todo/ops"
  (cd "$dir" && jq '{defaultBoard: "shop", boards: [
    (del(.statusToLane, .externalStatusToLane, .wipLimits) + {id: "shop", title: "Web shop"}),
    (del(.statusToLane, .externalStatusToLane, .wipLimits) + {id: "ops", title: "Operations", projectPrefix: "OPS", cardDirectory: "todo/ops", archiveDirectory: "todo/ops-archive"})
  ]}' "$config" > "$WORK/boards.json" && cp "$WORK/boards.json" "$config" \
    && "$AL" board card create OPS-1 --board=ops --title="Rotate the keys" --lane=READY --brief="Rotate them.") || return 1
  compare_with_owner ac22-default "$dir" && compare_with_owner ac22-ops "$dir" ops || return 1
  jq -e '[.board.lanes[].cards[].id] | index("DEMO-1") != null and index("OPS-1") == null' "$OUT/json/ac22-default-snapshot.json" || return 1
  jq -e '[.board.lanes[].cards[].id] == ["OPS-1"]' "$OUT/json/ac22-ops-snapshot.json" || return 1
  "$AW" --demo --project "$dir" --config "$WORK/real.toml" --headless-mode board --board ops --screenshot "$OUT/screenshots/ac22-ops.png" \
    && is_png "$OUT/screenshots/ac22-ops.png" || return 1
  snapshot "$dir" "$WORK/real.toml" "$OUT/json/ac22-none.json" nope || return 1
  jq -e '.sources.board_summary.failure.kind == "owner_error" and .sources.board_render.failure.kind == "owner_error" and .board.lanes == []' "$OUT/json/ac22-none.json"
}
# The view for a repository without a project comes first; then the app creates the project, sets it and installs an agent.
ac29_setup() {
  local dir="$WORK/setup"
  mkdir -p "$dir" && git init -q -b main "$dir" && echo '{"name":"demo/setup","require":{"php":"^8.3"}}' > "$dir/composer.json" || return 1
  "$AW" --demo --dir "$dir" --config "$WORK/real.toml" --headless-mode setup --screenshot "$OUT/screenshots/ac29-none.png" \
    && is_png "$OUT/screenshots/ac29-none.png" && [ "$(ls -A "$dir" | paste -sd' ')" = ".git composer.json" ] || return 1
  (cd "$ROOT" && AW_OWNER_BIN="$AL" AW_OWNER_PROJECT="$dir" BLOOD_CC="${BLOOD_CC:-clang-19}" blood test app -k "aw owner setup") 2>&1 \
    | tee "$OUT/logs/blood-owner-setup.txt"
  grep -Eq 'executed=1 passed=1 failed=0 skipped=0 refused=0' "$OUT/logs/blood-owner-setup.txt" || return 1
  jq -e '. == {version: 1, map: {languages: ["php"]}, git_actions: {commit: "denied"}}' "$dir/.agent-loop/init.json" || return 1
  [ -f "$dir/.claude/skills/agent-loop-workflow/SKILL.md" ] && [ ! -e "$dir/answers.json" ] || return 1
  shot "$dir" "$WORK/real.toml" setup "$OUT/screenshots/ac29-setup.png" && is_png "$OUT/screenshots/ac29-setup.png"
}
# agent-loop writes the answers of its wizard since the release that also prints what a setting does.
ac29_known() { (cd "$P" && "$AL" setup wizard --format=json) | jq -e 'all(.questions[]; has("consequence"))' > /dev/null; }
check AC-22 "with two boards the default and a chosen one equal the owner's JSON, and an unknown one is the owner's error" ac22_boards
check AC-20 "the Changes panel shows a change of the checkout and changes nothing in it" ac20_changes
if command -v blood > /dev/null; then
  check AC-19 "a card created in the app is on the board, and only a move of its shown revision counts" ac19_cards
  check AC-21 "a card edited in the app is changed on the board, and a task is paused, continued and abandoned" ac21_work
  check AC-23 "a card archived in the app is in the archive and ends its Run, and only the shown revision can be archived or restored" ac23_archive
  check AC-24 "the history and the graph of a task are read as the owner prints them" ac24_history
  check AC-25 "a Contract written in the app waits for approval, and only the shown revision can be replaced" ac25_contract
  check AC-26 "the Learning view lists what agent-learning reports, and a Finding is confirmed only as it was shown" ac26_learning
  check AC-27 "the Code view shows a file and where its names lead, and reading it changes nothing" ac27_code
  check AC-28 "a commit from the Changes panel holds the chosen files only, and names the task for which agent-loop forbids it" ac28_commit
  if ac29_known; then
    check AC-29 "a project is created, set and prepared for an agent in the app, each only after its preview" ac29_setup
  else
    skip AC-29 "this agent-loop has no 'setup apply --answers'"
  fi
  if ac31_known; then
    check AC-31 "a note on a line is kept by agent-loop, and the problem an analyzer reports is on its line" ac31_notes
  else
    skip AC-31 "this agent-loop has no 'analyzers'"
  fi
  check AC-18 "an approval bound to another digest is refused; the one bound to the shown Contract is recorded under the given name" ac18_decision
elif [ "${AW_ACCEPTANCE_REQUIRE_BLOOD:-0}" = "1" ]; then
  fail AC-18 "blood is not on PATH, so the decision commands were not run"
  fail AC-19 "blood is not on PATH, so the card commands were not run"
  fail AC-21 "blood is not on PATH, so the card and task commands were not run"
  fail AC-23 "blood is not on PATH, so the archive commands were not run"
  fail AC-24 "blood is not on PATH, so the history was not read"
  fail AC-25 "blood is not on PATH, so no Contract was written"
  fail AC-26 "blood is not on PATH, so the Learning records were not read"
  fail AC-27 "blood is not on PATH, so the links of a file were not read"
  fail AC-28 "blood is not on PATH, so nothing was committed"
  fail AC-29 "blood is not on PATH, so no project was set up"
  fail AC-31 "blood is not on PATH, so no note was written"
else
  skip AC-18 "blood is not on PATH"
  skip AC-19 "blood is not on PATH"
  skip AC-21 "blood is not on PATH"
  skip AC-23 "blood is not on PATH"
  skip AC-24 "blood is not on PATH"
  skip AC-25 "blood is not on PATH"
  skip AC-26 "blood is not on PATH"
  skip AC-27 "blood is not on PATH"
  skip AC-28 "blood is not on PATH"
  skip AC-29 "blood is not on PATH"
  skip AC-31 "blood is not on PATH"
fi

# ---- AC-01 and AC-03: the build and the whole test suite, which run before this script -------------------------

# AW_BLOOD_TEST_LOG names the output of a full `blood test app` of the same checkout, as CI has it.
ac03_all_tests() { tail -n 1 "$AW_BLOOD_TEST_LOG" | tee /dev/stderr | grep -Eq '^ok .* picked=[1-9][0-9]{2,} .* failed=0 skipped=0 refused=0$'; }
if [ -n "${AW_BLOOD_TEST_LOG:-}" ]; then
  check AC-03 "every test of the app passed, the upstream terminal tests included, and none was skipped ($AW_BLOOD_TEST_LOG)" ac03_all_tests
else
  skip AC-03 "the upstream terminal tests are part of 'blood test app'; name its output in AW_BLOOD_TEST_LOG to check it here"
fi
ac01_pins() {
  . "$ROOT/blood-pins.env"
  [ "$(cat "$HOME/.blood/toolchains/v$BLOOD_VERSION/.archive-sha256")" = "$BLOOD_TARBALL_SHA256" ] || { echo "the compiler is not the pinned one"; return 1; }
  [ "$(cat "$ROOT/pkg/.blood-commit")" = "$BLOOD_COMMIT" ] || { echo "pkg/ is not the pinned commit"; return 1; }
  # The toolchain directory can be right while another `blood` comes first on PATH.
  local found
  found="$(cd "$ROOT" && blood --version)" || return 1
  echo "$found" | grep -Eq "(^|[^0-9.])${BLOOD_VERSION//./\\.}([^0-9.]|$)" || { echo "blood on PATH is not $BLOOD_VERSION: $found"; return 1; }
  "$AW" --version
}
if command -v blood > /dev/null && [ -f "$ROOT/pkg/.blood-commit" ]; then
  check AC-01 "the binary runs here, and compiler and packages are the ones pinned in blood-pins.env" ac01_pins
else
  skip AC-01 "no Blood toolchain and pkg/ next to this script; see bin/blood-setup"
fi

# ---- summary ---------------------------------------------------------------------------------------------

echo
echo "$(grep -c "$(printf '\tPASS\t')" "$OUT/results.tsv" || true) passed, $(grep -c "$(printf '\tFAIL\t')" "$OUT/results.tsv" || true) failed, $(grep -c "$(printf '\tSKIP\t')" "$OUT/results.tsv" || true) skipped; table: $OUT/results.tsv"
exit "$failed"
