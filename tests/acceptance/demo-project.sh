#!/usr/bin/env bash
# Builds a small real Agent Loop project with the owner CLI: cards in every lane, one Contract waiting for a
# human approval and one approved Contract. Nothing is written by hand; every file comes from agent-loop or git.
# usage: demo-project.sh <project-dir>     (the directory must not exist yet)
# agent-loop is taken from $AGENT_LOOP_BIN, then $AGENT_LOOP, then packages/agent-loop/bin/agent-loop.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
AL="${AGENT_LOOP_BIN:-${AGENT_LOOP:-$here/../../packages/agent-loop/bin/agent-loop}}"
[ $# -eq 1 ] || { echo "usage: demo-project.sh <project-dir>" >&2; exit 2; }
[ -e "$AL" ] || { echo "demo-project.sh: agent-loop not found at $AL" >&2; exit 2; }
[ ! -e "$1" ] || { echo "demo-project.sh: $1 already exists" >&2; exit 2; }
mkdir -p "$1"
cd "$1"

al() { "$AL" "$@" > /dev/null; }
commit() { git add -A; git commit -q -m "$1"; }

git init -q -b main .
git config user.name "Demo Dev"
git config user.email demo@example.invalid
git config commit.gpgsign false
echo "# demo" > README.md
commit "init"

al setup scaffold --prefix=DEMO
commit "scaffold agent-loop"

# The title has an umlaut and an emoji: the owner escapes both as \uXXXX, the emoji as a surrogate pair.
al board card create DEMO-1 --title="Backlog idea: Grüße 😀" --lane=BACKLOG --summary="Just an idea"
al board card create DEMO-2 --title="Add hello.txt" --lane=READY --status=Selected --brief="Add a greeting file." --next="Plan it" --validation="test -f hello.txt"
al board card create DEMO-3 --title="Add bye.txt" --lane=READY --brief="Add a farewell file."
al board card update DEMO-3 --assignee="Demo Dev" --priority=1
al board card claim DEMO-3 --by=codex --expires=2030-01-01T00:00:00+00:00 --move-to-doing
al board card create DEMO-4 --title="In verification" --lane=READY --brief="Verify me."
al board card move DEMO-4 --to=DOING --actor="Demo Dev"
al board card move DEMO-4 --to=VERIFY --actor="Demo Dev"
al board card create DEMO-5 --title="Blocked work" --lane=READY --brief="Blocked."
al board card update DEMO-5 --priority=2
al board card move DEMO-5 --to=BLOCKED
al board card create DEMO-6 --title="Done and archived" --lane=BACKLOG
al board card archive DEMO-6 --disposition=completed --by="Demo Dev"
commit "cards"

# DEMO-2: a Contract that waits for a human approval.
al workflow plan DEMO-2 --by "Demo Dev" --file hello.txt --goal "Add hello.txt with a greeting." \
  --acceptance "hello.txt exists and contains Hello." --validation "test -f hello.txt" --format=json

# DEMO-3: a Contract approved by a named human. The approval needs the digest the owner printed for the plan.
plan="$("$AL" workflow plan DEMO-3 --by "Demo Dev" --file bye.txt --goal "Add bye.txt." \
  --acceptance "bye.txt exists." --validation "test -f bye.txt" --format=json)"
digest="$(printf '%s' "$plan" | grep -o 'sha256:[0-9a-f]\{64\}' | head -n 1)"
[ -n "$digest" ] || { echo "demo-project.sh: the owner printed no Contract digest for DEMO-3" >&2; exit 1; }
al workflow approve DEMO-3 --revision 1 --by "Demo Dev" --contract-sha256 "$digest"
commit "contracts"
