# Agent Loop gaps while dogfooding a Blood change

This log is from driving `AW-6025280392601335061` (left overview panel) through published
`voku/agent-loop` 0.24.14 on this repository. The native app is Blood, not PHP. Each item names the
command, what happened, and the language-agnostic interface a later adapter would need.

Approval note: the owner pre-approved the sessions and tasks for this run. Contract revision 3 was
recorded with `--by "Lars Moelleken" --recorded-by cursor-agent`. The workflow still returned
`decision_required` for that approval; there was no `--delegated` path.

## High

### Map indexes PHP and TypeScript only

- Command: `agent-loop map build --languages=php,blood --format=json`
- Result: `Unknown language: blood. Supported: php, typescript.`
- Default `agent-loop map build` indexed one PHP file, `tests/acceptance/compare.php`. `app/loop_view.blood` was absent.
- Command: `agent-loop map query aw_draw_view --format=json`
- Result: `"match_type": "none"`, empty `files`.
- Interface: `LanguageAdapter.index(root, paths) -> symbols[]` with `language`, `path`, `name`, `kind`, `span`. Unknown languages must be a declared skip, not a silent empty index. `map.languages` needs a Blood (or generic tree-sitter) adapter.

### Edit and impact require `Class::method`

- Command: `agent-loop edit --help`
- Result: usage is `agent-loop edit CLASS::METHOD`. Blood functions such as `aw_draw_view` are not class methods.
- Command: `agent-loop map impact` (same PHP method shape)
- Result: no Blood symbol to name.
- Interface: `EditTarget { language, path, symbol, kind }` where `kind` is `function | method | type | file`. `edit` should accept a path plus symbol, not only `Class::method`.

### No validation adapter for Blood commands

- Commands the Contract requires: `blood check app`, `blood test app`, `blood build --dev agent_workspace.main -o build/agent-workspace`
- Result: Agent Loop ran them as opaque shell strings. There is no adapter that knows `blood test` must end with `failed=0` and `refused=0`, or that a refused test did not compile.
- Interface: `ValidationAdapter.run(command) -> { exit, stdout, verdict }` where the adapter, not the host, decides pass. For Blood, `verdict` is pass only when the last line matches `failed=0` and `refused=0`.

### Session list has no JSON

- Command: `agent-loop session list --format=json`
- Result: the same text as without `--format=json`: `2026-12-29-aw-6025280392601335061-r3-ad133004 active   task=AW-6025280392601335061 claimed_by=cursor-agent`
- Command: `agent-loop session list --help`
- Result: help also printed the session list instead of usage in one run; `--format=json` is not a session-list contract.
- The overview therefore lists only sessions nested on `workflow status --all` tasks. It does not parse `.agent-loop/sessions`.
- Interface: `session list --format=json` returning `{ schema_version, sessions: [{ session_id, status, task_id, claimed_by, ephemeral, updated_at }] }`.

## Medium

### Contract scope is a PHP-shaped file list

- Command: `agent-loop workflow plan AW-6025280392601335061 --file=...`
- First plan failed: `--scope excludes --file path(s): .github/workflows/native.yml, AGENTS.md`
- The approved scope listed `app/keymap.blood` and omitted `app/keymap_tests.blood`. Adding `ToggleOverview` changed default binding counts (`52` → `53` on macOS, `42` → `43` elsewhere, palette `38` → `39`). Those asserts live in the omitted test file.
- Interface: `Contract.scope` should accept globs (`app/**/*.blood`) and a `tests_follow_sources` rule so a keymap change includes its tests. Plan should say which tests cover each scoped file.

### Review and Recall skip every Blood path

- Command: `agent-loop enter AW-6025280392601335061 --format=json`
- Result: `[SKIP] agent-map: missing for app/loop_view.blood` (and every other `.blood` file, plus the shell acceptance script and docs).
- Interface: Recall should compile from whatever `LanguageAdapter` indexed, and a skip should name the missing adapter, not imply the file has no symbols.

### `setup recommend` proposed map paths=`tests` only

- Command: `agent-loop setup recommend` during init
- Result: map paths pointed at `tests`, which holds `compare.php` and not `app/`.
- Interface: recommend paths from detected languages and source roots (`app`, `src`, `pkg`), not from the first PHP file found.

### Host policy would block the requested PR

- Command: `agent-loop setup host-status --agent=cursor --format=json`
- Result: `next_action`: `vendor/bin/agent-loop setup sync-policy --agent=cursor`
- `next_action_effects`: writes rules that block `git push`, `gh pr create` and `gh pr merge`.
- This run was asked to open a PR, so the policy was not applied.
- Interface: host policy must distinguish “agent may publish this branch” from “agent may merge”, and a dogfood or cloud run that was asked to open a PR needs an explicit publish grant.

### `board next-pull --format=json` exists and ranks nothing

- Command: `agent-loop board next-pull --format=json`
- Result: `{ "schemaVersion": 1, "type": "card-list", "count": 0, "cards": [] }` on the default board.
- The overview uses READY cards from `board render` instead. A fourth read was not added.
- Interface: if next-pull is the owner’s “next tasks” list, the default board config should declare pull priority, and the JSON should stay a card-list the app already decodes.

### PHP-only sqlite driver on first map build

- Command: `agent-loop map build`
- Result: `could not find driver` until `php-sqlite3` was installed.
- Interface: `setup doctor` should name missing PHP extensions before map build, in any language project.

## Low

### Plan warned about ignored `vendor/` and an uncommitted tree

- Command: `agent-loop workflow plan ...`
- Result: warning that the checkout differed from the base commit outside Contract scope, and that pre-review validation would export tracked files only, without ignored `vendor/`.
- The tree was committed and re-planned (revision 3).
- Interface: plan should ignore untracked local tool dirs, or say exactly which paths caused the warning.

### Placeholder Contract from a retry

- A failed first plan was retried and created a placeholder goal `x` at revision 1, later superseded.
- Interface: a failed plan must not write a Contract candidate. Retry should be idempotent.

### `session list` help printed the list

- Command: `agent-loop session list --help`
- Result: session rows, not help text.
- Interface: `--help` is global and must not run the command.

### Skills and review prompts assume PHP

- Installed skills under `.cursor/skills` talk about `map plan-capabilities`, `Class::method` refactors, and PHPStan floors.
- Interface: skills should branch on `LanguageAdapter.id`. A Blood project needs `blood check` / `blood test` in the review checklist, not PHPStan.

### Pre-review validation exports tracked files and drops `pkg/`

- Command: `agent-loop pipeline run AW-6025280392601335061 --workspace /agent/repos/agent-workspace`
- Result: because `app/keymap_tests.blood` was outside the approved scope, validation ran on an exported copy of tracked files. `pkg/` is gitignored, so `blood check app` failed with `dependency 'ui.terminal' is not a workspace member`.
- Interface: validation must run in a checkout that has the language toolchain artifacts, or the Contract must declare preparation (`bin/blood-setup`) as a validation step. Out-of-scope test files should be reported as a scope miss before export.

### Pipeline owns the candidate and forbids commits

- Command: `agent-loop pipeline status AW-6025280392601335061 --format=json`
- Result: `commit_authority.status = denied`, `reason_code = pipeline_owns_candidate`
- Slice SHAs therefore wait until the pipeline returns commit authority.
- Interface: either allow slice commits on the task branch during build, or define “slice” as a submitted candidate digest rather than a git SHA.

### Approval is `decision_required` even when the owner pre-approved

- Command: `agent-loop workflow approve AW-6025280392601335061 --revision 3 --by "Lars Moelleken" --recorded-by cursor-agent --contract-sha256 ...`
- Result: accepted as a recorded human decision. There was no delegated approval flag.
- Interface: `workflow approve --delegated --evidence <owner-message>` for a run the owner already approved, still recorded, still bound to the contract hash.

### Review found README refresh wording and a tautological AC

- After the first build, correctness and blindspot reviews returned `changes_required` for `app/README.md` still saying refresh runs only while a Board or Workflow view is open, and for `tests/acceptance/run.sh` AC-16 using `length >= 0`.
- Those are documentation and acceptance defects, not missing Blood tools. They still show that review prompts did not name `blood test` pass rules or the overview's refresh contract.
- Interface: review checklists should load language adapters and the Contract acceptance text, and a jq assertion that always passes should fail a validation adapter.

## What the overview did with the three reads

`board summary`, `board render` and `workflow status --all` were enough for Needs you, Blocked, Agent can continue, nested sessions, and READY cards. Missing pieces stay gaps: a session-list JSON, a Blood map, and a Blood validation adapter.
