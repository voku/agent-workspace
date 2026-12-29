# agent-workspace

Two things live here. See [AGENTS.md](AGENTS.md) for the rules and commands of both.

## The package workspace

One place to change the `voku/agent-*` packages together.

    bin/sync && bin/link && bin/check

Needs PHP 8.3+, Composer and Git.

## The native app

`app/` is a native terminal workspace, written in [Blood](https://github.com/anomalyco/blood). It has tabs and
splits, and it shows a project's Agent Loop board and workflow status, read-only, from the JSON that the
`agent-loop` CLI prints. Agent Loop owns the workflow. The app only displays it.

    bin/blood-setup --system-deps
    export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19
    blood test app
    blood build --dev agent_workspace.main -o build/agent-workspace
    build/agent-workspace

Needs Linux x86_64. `bin/blood-setup` installs the pinned Blood compiler into `~/.blood` and copies Blood's
packages into `pkg/`. With `--system-deps` it also uses apt and sudo to install clang-19, the UI development
packages and a software Vulkan driver, and puts wgpu-native into `/usr/local`. Every version and checksum is
in [blood-pins.env](blood-pins.env).

## Licence

MIT, see [LICENSE](LICENSE). `app/` is adapted from Blood's `apps/bterm`.
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md) says what that means for source and for binaries.
