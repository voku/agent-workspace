# agent-workspace

Two things live here. See [AGENTS.md](AGENTS.md) for the rules and commands of both.

## The package workspace

One place to change the `voku/agent-*` packages together.

    bin/sync && bin/link && bin/check

Needs PHP 8.3+, Composer and Git.

## The native app

What it looks like and what it does: https://voku.github.io/agent-workspace/

`app/` is a native terminal workspace, written in [Blood](https://github.com/anomalyco/blood). It has tabs and
splits, and it shows a project's Agent Loop board, workflow status, the evidence of a task and the Learning records, and the code with links between files, from the JSON
that the `agent-loop` CLI prints. You can set up a project and its coding agents, create, edit and move cards, start your coding agent on one, pause or
abandon a task, answer a pending decision, decide about a Finding or Proposal, and review the diff in a panel beside the terminal. Agent Loop owns the workflow: it checks
and records every answer.

    git clone https://github.com/voku/agent-workspace && cd agent-workspace
    bin/blood-setup --system-deps
    export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19
    blood build --dev agent_workspace.main -o build/agent-workspace
    bin/stage-bundle build/agent-workspace ~/.local/opt/agent-workspace
    ~/.local/opt/agent-workspace/agent-workspace --project ~/code/shop

Needs Linux x86_64. `bin/blood-setup` installs the pinned Blood compiler into `~/.blood` and copies Blood's
packages into `pkg/`. With `--system-deps` it also uses apt and sudo to install clang-19, the UI development
packages and a software Vulkan driver, and puts wgpu-native into `/usr/local`. Every version and checksum is
in [blood-pins.env](blood-pins.env). `blood test app` runs the tests.

`bin/stage-bundle <app> <new-directory>` makes a directory that runs without PHP: the app, and beside it
the standalone archive that [agent-loop](https://github.com/voku/agent-loop) releases, with its own PHP. PHPStan and other
checks are not in it: a project brings its own version and configuration, and Agent Loop runs the commands the project
names. The shell in the app does not get the bundled PHP on its PATH. See [app/README.md](app/README.md).

## Licence

MIT, see [LICENSE](LICENSE). That is also the distribution policy for the native app. `app/` is adapted from Blood's `apps/bterm`.
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md) says what that means for source and for binaries.
