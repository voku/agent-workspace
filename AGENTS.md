# agent-workspace

This repository has two parts: the PHP package workspace (everything up to "Native app" below) and the native app. `research/` keeps finished measurements with their raw results: nothing builds, runs or uses it, and a result there is not changed afterwards.

Local checkouts of the agent-loop packages, linked so that one API change can be made and tested across all of them. Each folder in `packages/` is its own Git repository and is ignored here. Read a package's own `AGENTS.md` before you change it: it says what that package owns.

## Dependency order (a package may only use those before it)

    agent-graph, agent-kanban, agent-session, agent-skills
    agent-map, agent-learning              use agent-graph
    agent-edit, agent-recall-compiler      use agent-map (recall also, optionally, agent-learning)
    agent-loop                             uses all of the above
    agent-loop-runner                      uses agent-loop
    agent-ui                               uses agent-loop (runner is optional)

## Commands

- `bin/sync`: clone or fast-forward all packages. Checkouts with work in progress are only fetched.
- `bin/link [package...]`: install packages against the local checkouts. Rerun after a dependency change.
- `bin/check [--affected] [--only=test|phpstan] [--jobs=N] [package...]`: `--affected` adds everything that depends on the named packages. Logs are in `.logs/`.
- `bin/check-floors [package...]`: PHPStan against the lowest published sibling versions the constraints allow.
- `bin/release-plan`: changed packages in release order with a suggested version, and constraints that reject the current version.

## Changing an API

1. Change the owner first, with a test there. Then change its consumers.
2. Use the same branch name in every repository you touch, and open one pull request per repository.
3. Run `bin/check --affected <owner>`.
4. Release in the order `bin/release-plan` prints. A consumer's constraint is raised only once the owner's version is published.

Decide the versions yourself, do not ask the maintainer for them: run `bin/sync`, then `bin/release-plan`, and check its suggestion against the diff and `packages/agent-loop/docs/compatibility.md`. Run `bin/check` on the combined mains before the first tag, because a tag is permanent. When a skill in `resources/skills` changed, agent-ui needs its assets regenerated and the floor of that package raised.

To try a version that is not tagged yet, set `"version"` for that package in `repos.json` and rerun `bin/link`.

## Limits

- `bin/link` writes `composer.workspace.json` and `.lock` into each package, excluded through `.git/info/exclude`. Never commit path repositories or `dev-main` to a package.
- A green run here proves the local checkouts fit together. It does not replace the installed-consumer checks against published releases.
- `vendor/voku/*` are symlinks: an edit there changes the sibling repository.

## Native app

`app/` is a terminal workspace written in Blood, adapted from Blood's `apps/bterm`. `pkg/` holds Blood's own packages, copied by `bin/blood-setup` and ignored here. `workspace.blood` joins the two. Read `app/README.md` before you change the app.

### Commands

- `bin/blood-setup [--system-deps]`: install the pinned compiler into `~/.blood` and copy `pkg/` from the pinned Blood commit. `--system-deps` adds clang-19, the UI packages, a software Vulkan driver and wgpu-native in `/usr/local`, with apt and sudo. Rerun it after a pin changed.
- `export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19`: needed once per shell.
- `blood check app`: types only, fast.
- `blood test app`: must end with `failed=0` and `refused=0`. A refused test did not compile.
- `blood build --dev agent_workspace.main -o build/agent-workspace`
- `build/agent-workspace --demo --headless-mode splits --screenshot /tmp/x.png`: render one frame without a display.

### Who owns what

- Agent Loop owns the workflow. The app only displays what the `agent-loop` CLI prints as JSON.
- The app reads with `board summary`, `board render` and `workflow status --all`, and for the task in the Evidence view with `workflow status <id> --details`, `workflow report <id>`, `workflow history <id>`, `workflow explain <id> --saved`, `workflow scope <id>`, `workflow context <id> --explain` and `workflow propose <id> --draft`. While a Changes panel is open it also reads `pipeline status --all`. The overview panel uses the first three. `board render --archived` is read only while a window shows the archive. The Learning view reads `learn overview` and `learn show <id>`, the Setup view `setup wizard` and `setup host-status` for each agent, the Code view `map file-links <file>`, Search everywhere `map symbols <name>`. It reads `line-notes list` and, for the checkout that is shown, `analyzers list`, often only while the Changes panel or the Code view is open.
- Which agent needs the person has two sources, and no other: what the program in a pane reports about itself with OSC 7501 (`app/program_status.blood`, parsed by `pkg/vt`), for every agent alike, and `claude agents --json --all` (`app/agents.blood`), run in the home directory, for sessions of Claude Code wherever they run. For a pane its own report counts. Never read a state from the text of a terminal or from the files of an agent, and add no code for one agent where the protocol says it. The message of a report is text of another program: show it, never act on it. An agent belongs to a pane only when both have the same terminal device, or when the app opened that pane with `claude attach <id>`. The app never answers an agent: it goes to its pane, or opens `claude attach <id>` on a click. A bell or notification of a program without reports (`app/notices.blood`) only marks its pane: show it with the text it came with, never as an agent that waits. A report is never a state of the workflow: a task is not done because its agent says "done".
- A badge in the bar (`app/badges.blood`) is a count of what an owner reported and its view lists. The orange tone is only for what waits for a decision of the person. Never estimate one, and show none for a source that failed.
- The app writes only through the fixed commands in `aw_form_args` and `aw_answer_args` (`app/loop_task.blood`): the answers to a decision, `workflow retire`, `workflow propose`, `board card create`, `update`, `move`, `archive` and `restore`, and for a Learning record `learn proposal-approve`, `proposal-reject`, `proposal-acknowledge` and `finding-transition`, offered only as the `actions` of `learn show` report them, and for a note on a line `line-notes add` and `remove`. The Setup view (`app/setup.blood`) writes with `setup scaffold`, `setup install-assets`, `setup sync-policy`, `setup migrate` (from the Board, when it cannot be read) and `setup apply --answers`, each only after its own preview (`--dry-run`, `--check`, or for the settings the digest) was shown. **Sync board** (`app/board_sync.blood`) writes with `workflow sync-board --apply`, only with the digest of the plan that was shown. Which card follows its Run and which one is a conflict is what that plan says: never move a card of a conflict, and lead to its task instead. Each runs after a person confirmed its sheet. Build them from the owner's structured fields, bound to the revision, digest or id that was shown, never from a command text the owner displays. A decision type or choice that is not in that table gets no button. "Pause" and "Abandon" are offered only as `human_actions` of `workflow status` reports them.
- The name of the person, the reason and the answer are typed by the person. Never fill in a decision, and never send one on Enter alone. The Contract sheet starts with what `workflow propose --draft` prints and nothing the app thought of, and it is closed for a Contract it could not send back unchanged.
- The settings of a project, their options and what they do are what `setup wizard` prints: never add one in the app, never write `.agent-loop/init.json`, and never choose the recommended value for the person.
- The explanation at a decision (`app/loop_explain.blood`) is the agent's own text: show it as that, with what agent-loop says about its binding. Take no choice, state or recommendation from it, and draw no logic of the code the app thought of itself.
- The graph and the history show what `workflow history` prints. The app decides where a shape stands, never which routes there are, which were taken or in which order things happened.
- Never rebuild workflow state from terminal output. The steps through the last output (`aw_next_named` in `app/term_links.blood`) read it only on the person's key and only for lines of files that are there. Never parse card files or `kanban.config.json` in the app.
- Never infer which decision a human must take or which lane move is legal: the lanes offered are the `transitions` agent-kanban reports for the card's lane. Never run a suggested next action.
- "Start agent" opens a tab with the person's own coding agent, only on a click. Its prompt holds the task id and fixed text, never text from a card, and tells the agent not to decide. The app never reads the agent's output.
- The Changes panel reads Git only through `aw_git` with `aw_git_args`, `aw_patch_args` and `aw_unfiltered` (`app/changes.blood`), so a repository's configuration cannot start a program. A new Git command needs a case in the test "starts no program". It never stages, reverts or commits.
- "Last turn" (`app/turns.blood`) begins when a program in a pane reports with OSC 7501 that it works, never from the text of a terminal. What it remembers is written with `aw_turn_env` into the state directory of the app: no file, index, branch or object of the project may change. It says what changed since then, never who changed it, and it is no state of the workflow.
- A commit and a push (`app/commit.blood`) are the person's own: only from a sheet they confirmed, only through `aw_commit_args`, `aw_name_args` and `aw_push_args`, and only after `aw_job_stale` found the files, the commit and the destination as they were shown. These run Git as a terminal does, with the hooks of the repository, and show what a hook said. The message is typed by the person, or asked for with **Suggest** and then confirmed like a typed one. Never add a way to overwrite commits, delete a branch or push something that was not shown. What agent-loop says in `commit_authority` is shown as it is: never read a permission or a checkout into it.
- "Suggest" (`app/suggest.blood`) asks the person's own agent for a commit message, only on a click and only once. What is sent is what `aw_ask_text` builds: the shown lines of the chosen files, the text in the field, the last messages without trailers and the installed skill. A known agent gets no tools or a read-only sandbox. The answer is a text in the field that Undo takes back: never commit it without the person, and never let a message go while `[why?]` stands in it.
- A report of the watcher (`app/watching.blood`) only makes the next read due: never take a change from it, and keep the reading at intervals for where it does not work.
- Notes and problems on lines (`app/line_notes.blood`) stand where `line-notes list` and `analyzers list` say they are now: never move one in the app. Which analyzers a project has, how they are called and what their output means belongs to agent-loop, for every language alike: never name or read a tool here. `analyzers run` starts only on a click. A result that failed is shown as failed and an old one as old, never as no problem. "Send to agent" puts a fixed sentence with paths into the terminal without Enter, never the text of a note, and not while that agent waits for the person.
- A file is written only by `aw_edit_write` (`app/edit_app.blood`), on the person's own Save, and only when it is still the text on disk that the shown one started from. Never write from a poll, a draw or a click that is not Save, never save for the person, and never let unsaved text go without asking: every way a window or the app closes goes through `aw_unsaved_names` or `aw_unsaved_all`. What another program changed is merged only where both sides changed different lines, as one step of undo. The copies of unsaved text (`app/unsaved.blood`) are written to the state directory of the app only, taken back only from an app that is gone, and shown as unsaved: they never become a file of the project without Save. Nothing the owner knows about the file on disk is drawn on a text that differs from it.
- Where a name is, which files a page, a stylesheet or a script loads and which load it is what `map file-links` prints: for the files agent-loop follows: never look for a declaration in the app, and list the places when the owner says it is not `certain`. A name is a link only where the shown text has it at the printed column. A path in a text is a link only when it is exactly a file of the list Git gives (`aw_book_args`); draw such texts with `aw_linked` or `aw_kv_linked`. The tree shows that same list and never reads a directory. Which files it marks as changed is what Git says (`aw_mark_args`); only the time it saw a change is the app's own. The search in all files is `git grep` (`aw_search_args`), run once more for the records of Agent Loop so that they stand last. The history of a file (`app/file_history.blood`) is `git log` and, for the chosen commit, `git diff` (`aw_past_args`, `aw_patch_args`): it only shows, and never checks out, reverts or restores a version. Who changed a line (`app/line_authors.blood`) is `git blame` (`aw_authors_args`) for the text on disk: draw it only beside that text (`aw_authors_fit`). A shortcut of a view is one row of `AW_PRESET_ROWS` (`app/key_presets.blood`) with a key for every preset, and the same row in the table of `app/README.md`. It counts only outside the terminal, and only where `aw_go_fits` says it has a meaning; elsewhere the key keeps what it does in the whole app.
- The page of a Markdown file (`app/page.blood`) is made here from the text that is shown. Load nothing for it, neither an image nor anything from the web, run no HTML of it, and open a link to the web only on a click. A link to a file counts only when the list Git gives has it.
- A language server (`app/lang_app.blood`) starts only on a click, or because the person named it in `language_servers`: it can run code of the project. It is a second source for names, structure and problems next to `map file-links`, shown only for the text it was given, and never a check of the workflow: do not send its problems to agent-loop or count them in a badge. Take no change of a file from it. Its pipes never block the window; what it was not asked for is answered with `null`.
- Search everywhere (`app/everywhere.blood`) finds a declaration only through `map symbols` or a running language server, a file in the list of Git, a task or card in the data already read, and an action in the palette's list. It goes to a place or runs an action a shortcut could run, and it writes nothing itself. Take an answer only for the text and project it was asked for, and let Enter wait for it, so that the result does not depend on how fast the owner is.
- An exit code of 0 is not a passed check. A source is good only when its JSON has the expected schema version and shape.
- Show a value the app does not know as it is. Show invalid JSON and an unsupported schema version as an error.
- No web server, HTML, WebView, database or second workflow state machine.
- TLS stays `tls.Disabled` in every provider list: Blood calls its own TLS unaudited and not for production. Turning it on is the maintainer's decision.
- Never edit `pkg/`. A change there belongs upstream in Blood and arrives here with a new pinned commit.

### Landing page

`site/` is the page at https://voku.github.io/agent-workspace/. `site/build <app> <agent-loop> <new-directory>` makes it; CI does so on every run and publishes it from `main`.

- Nothing on the page is typed that the repository already says: versions come from `blood-pins.env`, shortcuts, agents, language servers and the index from `app/README.md`, the commands from `README.md`. The build fails when a link has no section there or a view is not named.
- The pictures are drawn during the build by the app itself, from the shop that `site/demo-project.sh` makes with agent-loop. Never add a picture by hand.
- A new feature that a user would look for is named on the page in the pull request that adds it. Say only what the app does now, and keep its limits on the page.
- No request to another site, no framework, no tracking. The only script copies the commands.

### Pins

`blood-pins.env` holds every version and checksum: the Blood compiler, the Blood commit for `pkg/`, wgpu-native, the C compiler, the Agent Loop release that CI installs and the one in the bundle. `bin/blood-setup` and CI both read it.

Change a pin in a commit of its own:

1. Take a new checksum from the release itself, and compare it with a second download.
2. For a new Blood version, change `toolchain:` in `workspace.blood` too. Take the `pkg/` commit from the same release or later, and say in the commit message which upstream changes to `apps/bterm` were or were not taken over.
3. Run `bin/blood-setup --system-deps`, then check, test, build and render a screenshot.
4. Update the commit and versions named in `THIRD-PARTY-NOTICES.md`.

### CI

CI is `.github/workflows/native.yml`, which also runs `tests/acceptance/run.sh` against the published `voku/agent-loop` and builds the landing page. The PHP tooling has no workflow.

### Limits

- Only Linux x86_64 is set up and tested.
- Every UI library is linked as optional. A build without one still succeeds, but the binary can only run headless. CI checks the linked libraries for this reason.
- No binaries are distributed. The notices a binary would need are in `licenses/`.

### Bundle

`bin/stage-bundle` puts agent-loop's released standalone archive beside the app, unchanged and pinned in `blood-pins.env`.
Do not build a second PHP or a second Agent Loop here: what the bundle lacks belongs into agent-loop's archive and arrives
with a new release. PHPStan and other checks of a project are not bundled, they run in the project's version. Do not put the
bundled PHP or Agent Loop on the project shell's PATH. `licenses/` covers the native binary only. A public binary release
still needs a source and security-update policy.

<!-- agent-loop:project-instructions:begin -->
## agent-loop workflow router

Use `voku/agent-loop` for governed work; detailed procedures live in installed skills and CLI help. When setup is uncertain, run `vendor/bin/agent-loop setup host-status --agent=<host> --format=json` (omit `--agent` only when your host is unknown) and obey `next_action_kind` / `next_action`; `runtime_boundary` grants no mutation authority. Troubleshoot with `vendor/bin/agent-loop setup status` or `setup install-assets --agent=<host> --dry-run`.

Before the CLI is runnable, do only reversible workspace bootstrap, not product edits, approvals, or owner artifacts. Missing dependencies or preferred tools alone are not terminal blockers.

One small fix that the developer asked for in this conversation: as soon as you know the file, before you read the code or any skill, run `vendor/bin/agent-loop quick "<goal>" --file=<path> --verify="<test command>"`. Nobody approves or reviews it, so it is only for at most 2 existing files and the CHANGELOG (repeat `--file`; `quick` adds the CHANGELOG itself), 60 lines added plus removed, nothing left to decide, and no change, even if requested, to a public interface (names, parameters, types), dependency, persisted data or what a safeguard enforces; the fix keeps security, compatibility requirements and unrelated results, exceptions and side effects. Otherwise use `workflow plan`. These are all its rules, so you need no help text. Then read the code: if a point does not hold or is unclear, do not edit, use `vendor/bin/agent-loop workflow plan <task-id> --supersede`; else edit and run `vendor/bin/agent-loop finish <task-id>`.

For durable tasks, run `vendor/bin/agent-loop enter <task-id> --format=json` before edits and `vendor/bin/agent-loop finish <task-id> --format=json` after host work; follow each returned `next_action_kind` / `next_action` until `none` / complete. When a complete `finish` reports `isolated_workspace`, its reviewed change is still uncommitted in that Run worktree: perform its `host_work` (integrate the change, then remove the worktree). Execute `command`, fill evidence-backed `command_template`, perform `host_work`; only `decision_required` needs a genuine human-authority decision. Explain the exact current decision subject in your own words and keep its question: `human_decision.brief` (for a Contract approval its `human` part) is context for you, and `brief.rewrite` is the developer's reply to it. Do what that reply says, with the `developer-communication` skill when it is installed (where they differ, the reply and this paragraph win), and never cut a limit, warning or open question that could change the answer. Write in `brief.translate_to` when it is set, else in `brief.language`. Relay the brief itself unchanged only when asked. After your version add one line that starts `My advice (not agent-loop's):` and names its evidence, or says `none`; never invent approval, a benefit, a cost or an owner recommendation. Give the full card when asked. Leave choice commands out unless asked: when the developer answers, run the chosen choice's command yourself, from the result you showed and for the decision the developer answered, with `--by <developer>` (and `--recorded-by <agent>` where accepted), never asking them to type or `!`-prefix it. A review acknowledgement or Learning disposition returned as `command_template` is your work: record it with `--by <your own actor name>`, then tell the developer what you recorded. While a decision stays open, end each message to the developer with the question of every open decision (its first brief line joined with that line's indented rows), one line each, in a final paragraph of its own; leave out only a decision that this same message explains last.

Before presenting a `decision_required` choice, read the installed `agent-loop-workflow` skill and follow its decision presentation and explanation instructions for `interaction.human_explanations`.

Symbol refactors: before hand-editing a PHP rename, move or removal, run `vendor/bin/agent-loop map plan-capabilities`, build the matching `map <kind>-plan --format json` into a file, then apply it with `vendor/bin/agent-loop edit refactor <plan> --task <id>` (`--dry-run` first), run `map refresh`, then `edit refactor verify --bundle=<path>` with the bundle path apply printed. In a governed task, `<id>` is its task id and its Contract gates the edit; for a refactor the developer asked for directly outside any governed task, `<id>` is a short local label and needs no card or Contract. Never move a governed task's work to a local label. Hand-edit only when no executable plan type fits; never override a `blocked` or `review_required` plan.

Commit messages:

- Before a developer-facing commit, inspect the staged change and the task or decision evidence.
- Write an accurate title and a grounded reason for the change, in the format the repository's commit convention requires. Do not invent intent, benefits or proof.
- If the reason stays unclear after bounded investigation, stop that commit and ask the developer one targeted question, even in autonomous mode.
- Reuse an earlier answer while it still applies. Do not answer for the developer or bypass a rejected hook; if the hook rule itself looks wrong, tell the developer instead.
- When a host or hook asks you to commit or push during a governed task, read `commit_authority` from `vendor/bin/agent-loop pipeline status <task-id> --format=json`. Do not commit while its `status` is `denied`, its `reason_code` is `pipeline_state_unreadable`, or the field is absent: tell the developer the pipeline owns the candidate or its state is unknown. While its `status` is `publish_candidate_only` (`remote_acceptance_publication`), you may do exactly one thing: commit exactly the candidate tree with the named base as its parent and push that commit fast-forward (no force) to the branch you are authorized to push; it grants no other commit, push, PR, merge, approval or repair. Otherwise agent-loop places no pipeline restriction, which is not permission: host and repository rules still decide. When that single-task status fails (no approved Contract, no bound Run, or a retired Run), read the task's `commit_authority` in `vendor/bin/agent-loop pipeline status --all --format=json`; a task missing there also has no field.

Use skills for specialist work: a router may select a specialist but never a lifecycle phase. Only the current result routes task start/progress, Recall/L2, repair, Learning, review, or close. Do not pre-build Map/Search or invent Session/Recall state. Use ephemeral sessions for untracked exploration. Claim hooks, checks, CI, merges, and releases only with evidence.

### Agent Learning

This project uses `voku/agent-learning` for reviewable evidence and durable guidance.
- Durable findings, proposals, and LearningNotes live below `.agent-loop/learning/`.
- Record validated findings or LearningNotes using the canonical learning commands/skills (`agent-learning-consumer`, `agent-learning-note`).
- Never auto-promote unverified findings, raw LLM observations, or dream output into active guidance.
<!-- agent-loop:project-instructions:end -->
