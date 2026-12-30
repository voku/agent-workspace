# agent-workspace

Two things live here. See [AGENTS.md](AGENTS.md) for the rules and commands of both.

## The package workspace

One place to change the `voku/agent-*` packages together.

    bin/sync && bin/link && bin/check

Needs PHP 8.3+, Composer and Git.

## The native app

`app/` is a native terminal workspace, written in [Blood](https://github.com/anomalyco/blood). It has tabs and
splits, and it shows a project's Agent Loop board, workflow status, the evidence of a task and the Learning records, and the code with links between files, from the JSON
that the `agent-loop` CLI prints. You can create, edit and move cards, start your coding agent on one, pause or
abandon a task, answer a pending decision, decide about a Finding or Proposal, and review the diff in a panel beside the terminal. Agent Loop owns the workflow: it checks
and records every answer.

    bin/blood-setup --system-deps
    export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19
    blood test app
    blood build --dev agent_workspace.main -o build/agent-workspace
    build/agent-workspace

Needs Linux x86_64. `bin/blood-setup` installs the pinned Blood compiler into `~/.blood` and copies Blood's
packages into `pkg/`. With `--system-deps` it also uses apt and sudo to install clang-19, the UI development
packages and a software Vulkan driver, and puts wgpu-native into `/usr/local`. Every version and checksum is
in [blood-pins.env](blood-pins.env).

A Linux x86_64 feasibility proof can stage a pinned StaticPHP CLI and a Composer-locked Agent Loop
beside the native binary (`bin/build-runtime-poc`). Staging also copies `licenses/` beside that
runtime. That runtime is not a release: see [app/README.md](app/README.md) and
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md). The project shell's PATH is left unchanged.

## Licence

MIT, see [LICENSE](LICENSE). That is also the distribution policy for the native app and the staged
portable runtime. `app/` is adapted from Blood's `apps/bterm`.
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md) says what that means for source and for binaries.
