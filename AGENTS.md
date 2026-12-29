# agent-workspace

This repository has two parts: the PHP package workspace (everything up to "Native app" below) and the native app.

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

`app/` is a terminal workspace written in Blood, adapted from Blood's `apps/bterm`. It also shows a project's Agent Loop board and workflow status. `pkg/` holds Blood's own packages, copied by `bin/blood-setup` and ignored here. `workspace.blood` joins the two. Read `app/README.md` before you change the app.

### Commands

- `bin/blood-setup [--system-deps]`: install the pinned compiler into `~/.blood` and copy `pkg/` from the pinned Blood commit. `--system-deps` adds clang-19, the UI packages, a software Vulkan driver and wgpu-native in `/usr/local`, with apt and sudo. Rerun it after a pin changed.
- `export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19`: needed once per shell.
- `blood check app`: types only, fast.
- `blood test app`: must end with `failed=0` and `refused=0`. A refused test did not compile.
- `blood build --dev agent_workspace.main -o build/agent-workspace`
- `build/agent-workspace --demo --headless-mode splits --screenshot /tmp/x.png`: render one frame without a display.

### Who owns what

- Agent Loop owns the workflow. The app only displays what the `agent-loop` CLI prints as JSON.
- The app runs three read commands and nothing else: `board summary`, `board render` and `workflow status --all`, each with `--format=json`.
- Never rebuild workflow state from terminal output. Never parse card files or `kanban.config.json` in the app.
- Never infer which decision a human must take or which lane move is legal. Never run a suggested next action.
- An exit code of 0 is not a passed check. A source is good only when its JSON has the expected schema version and shape.
- Show a value the app does not know as it is. Show invalid JSON and an unsupported schema version as an error.
- No web server, HTML, WebView, database or second workflow state machine.
- Never edit `pkg/`. A change there belongs upstream in Blood and arrives here with a new pinned commit.

### Pins

`blood-pins.env` holds every version and checksum: the Blood compiler, the Blood commit for `pkg/`, wgpu-native, the C compiler and the Agent Loop release that CI installs. `bin/blood-setup` and CI both read it.

Change a pin in a commit of its own:

1. Take a new checksum from the release itself, and compare it with a second download.
2. For a new Blood version, change `toolchain:` in `workspace.blood` too. Take the `pkg/` commit from the same release or later, and say in the commit message which upstream changes to `apps/bterm` were or were not taken over.
3. Run `bin/blood-setup --system-deps`, then check, test, build and render a screenshot.
4. Update the commit and versions named in `THIRD-PARTY-NOTICES.md`.

### CI

`.github/workflows/native.yml` runs setup, check, test, build and headless rendering on ubuntu-24.04, then `tests/acceptance/run.sh` against the published `voku/agent-loop`. Each run uploads one artifact, `native-linux-x86_64-<commit>`: screenshots, logs and `build-metadata.json` with the pins, checksums and tool versions. The binary is not uploaded. The PHP tooling has no workflow.

### Limits

- Only Linux x86_64 is set up and tested.
- Every UI library is linked as optional. A build without one still succeeds, but the binary can only run headless. CI checks the linked libraries for this reason.
- No binaries are distributed. The notices a binary would need are in `licenses/`.

### Portable PHP proof

`runtime/php-pins.env` pins the StaticPHP archive and `runtime/composer.lock` pins the installed owner
CLI and its dependencies. Change a pin in a commit of its own: take the checksum from the release,
compare it with a second download, then rerun the native CI including the portable-runtime checks.
The native app and the staged runtime use the repository's MIT distribution policy. The dual-licensed
lock packages `voku/portable-utf8` and `voku/portable-utf8-emoji-data` are taken under Apache-2.0;
`runtime/lock-licences.json` records every chosen licence. `licenses/` holds the licence texts and
NOTICE files, and staging copies that directory beside the runtime. `bin/check-licences` fails if
any lock package has no licence file. Do not put the proof's PHP or Agent Loop on the project
shell's PATH. A public binary release still needs a source and security-update policy for the
bundled PHP build.
