# agent-workspace (the native app)

A native terminal workspace with tabs and split panes, plus two read-only views of the Agent Loop project
you are working in: the **Board** (cards in lanes) and the **Workflow** status (what needs you, what the
agent can continue). It is written in [Blood](https://github.com/anomalyco/blood), entry point
`agent_workspace.main`, and is adapted from Blood's `apps/bterm` (see
[THIRD-PARTY-NOTICES.md](../THIRD-PARTY-NOTICES.md)). The terminal, tabs, splits, themes, settings and
command palette are bterm's.

Agent Loop owns the workflow. The app only shows what the `agent-loop` CLI prints as JSON. It never reads
cards or `kanban.config.json` itself, never decides what a human has to do or which lane change is allowed,
and never runs a next action.

## Building and running

    export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19
    blood test app
    blood build --dev agent_workspace.main -o build/agent-workspace

    build/agent-workspace                          # project = nearest .agent-loop at or above the working directory
    build/agent-workspace --project ~/code/shop    # name the project; the shell starts there too
    build/agent-workspace --project ~/code/shop --snapshot-json -          # what the views would show, as JSON
    build/agent-workspace --demo --project ~/code/shop --headless-mode board --screenshot board.png

The toolchain setup is in the [repository README](../README.md).

## The views

The bar at the top of every window has a switch: **Terminal | Board | Workflow**. Each window has its own
view; the terminal sessions keep running while another view is shown.

- **Board:** one column per lane, in the owner's lane order, with the owner's counts. A card shows its id,
  title, priority, claim owner and the workflow group Agent Loop put it in. Click a card for the detail
  panel: workflow status, the next action Agent Loop projects (shown, never run), the decision text when a
  human decision is needed, claim, sessions and the card fields. Lanes that do not fit are listed by name
  with their counts.
- **Workflow:** the tasks in the owner's groups, in the order Agent Loop declares them (needs you, agent can
  continue, blocked, completed, unknown), each with run, revision, lane and next action. A group the app
  does not know is listed after these under the owner's name for it.

Both views say where their data comes from and how old it is, and both show failures instead of hiding
them: a command that could not be started, timed out, exited with an error, printed something that is not
JSON, or printed a schema version or shape the app does not know. A zero exit code alone is never treated as
success. Values the app does not know are shown as they are, as unknown.

### Where the data comes from

Three commands, run with the project root as the working directory, without a shell:

    agent-loop board summary --format=json
    agent-loop board render --format=json
    agent-loop workflow status --all --format=json

The executable is `agent_loop_bin` from the config if set, else `<project>/vendor/bin/agent-loop` if that
file exists, else `agent-loop` from `PATH`. Each command has 20 seconds.

A background thread runs them, so the window never waits for a subprocess. Data is read when a view is
opened, when you ask for a refresh, and every `loop_refresh_secs` seconds while a Board or Workflow view is
open in any window. Nothing is read while every window shows its terminal.

## Flags

| Flag | Meaning |
|---|---|
| `--project <path>` | The Agent Loop project for the views, and the shell's start directory unless `--dir` is given. Default: the nearest directory with `.agent-loop` at or above the working directory. |
| `--snapshot-json <path>` | Read the project once, write the decoded snapshot as JSON to `<path>` (`-` for stdout) and exit. Exit 0 even when a source failed, because the failure is in the document. Exit 1 when there is no project or the file cannot be written. |
| `--headless-mode <m>` | View for `--demo --screenshot`: `terminal`, `settings`, `palette`, `splits`, `board` or `workflow`. `board` and `workflow` read the project once before drawing. |
| `--screenshot <path>` | Render one 2x PNG without a window and exit. |
| `--demo` | A static terminal showcase instead of a shell. |
| `--dir <path>` | Start the shell in this directory. |
| `--cmd <command>` | Run a shell command instead of the login shell. |
| `--config <path>` | Load and save the configuration at this path. |
| `--dark`, `--light` | Override the configured theme. |
| `--cols <n>`, `--rows <n>` | Size of the first terminal (default 100x30). |
| `--ws <url>`, `--auth-env <var>`, `--allow-insecure`, `--allow-private-ips` | Attach to a remote PTY over WebSocket (one pane, no views). |
| `-V`, `--version`, `-h`, `--help` | Print the version or the usage. |

## Keys

Defaults for Linux and Windows; on macOS use `Cmd` in place of `Ctrl` for these.

| Keys | Action | Name in `[keys]` |
|---|---|---|
| `Ctrl+Shift+Y` | Show Terminal | `show_terminal` |
| `Ctrl+Shift+B` | Show Board | `show_board` |
| `Ctrl+Shift+G` | Show Workflow | `show_workflow` |
| `Ctrl+Shift+R` | Refresh Agent Loop Data | `refresh_agent_loop` |
| `Esc` (in Board or Workflow) | Close the detail panel, then go back to the terminal | |
| `Ctrl+Shift+P` | Command palette (has all four actions under "View") | `toggle_command_palette` |
| `Ctrl+Shift+T`, `Ctrl+Shift+O`, `Ctrl+Shift+E` | New tab, split right, split down | |
| `Ctrl+,` | Settings | |

While the Board or Workflow view is shown, nothing you type or click reaches the terminal behind it.
Shortcuts that act on a pane (copy, paste, find, close pane, focus, resize, clear) do nothing there;
shortcuts that act on tabs and splits switch back to the terminal first; window and app shortcuts work as
usual. The palette lists every action with its current shortcut.

## Configuration

`$XDG_CONFIG_HOME/agent-workspace/config.toml`, or `~/.config/agent-workspace/config.toml`, or the path
given with `--config`. The file is reloaded when it changes. The keys added for the views:

| Key | Default | Meaning |
|---|---|---|
| `agent_loop_bin` | `""` | Path of the `agent-loop` executable. Empty means: the project's `vendor/bin/agent-loop`, else `agent-loop` from `PATH`. |
| `loop_refresh_secs` | `5` | Seconds between refreshes while a view is open. `0` turns the periodic refresh off (opening a view and Refresh still read). At most 3600. |

Shortcuts are set in a `[keys]` table, for example `"ctrl+shift+b" = "show_board"`. All other keys (theme,
fonts, padding, opacity, scrollback, shell integration, clipboard, bell, quick terminal) are bterm's and can
be changed in Settings.

## Files

| File | Role |
|---|---|
| `loop_model.blood` | The data the views show: snapshot, sources, failures |
| `loop_decode.blood` | Strict decoding of the three JSON documents (schema version and shape) |
| `loop_fetch.blood` | Project discovery, the three read commands, the snapshot JSON |
| `loop_view.blood` | Drawing of the Board and Workflow views |
| `loop_app.blood` | The background refresh thread, view switching, input routing, `--snapshot-json` |
| everything else | bterm: `main.blood` (app host), `chrome.blood` (bar, palette, settings), `keymap.blood`, `config*.blood`, `layout.blood`, `transport.blood`, `worker.blood`, `args.blood`, `themes.blood`, `notif.blood`, `redact.blood`, `cli_cmds.blood`, `inspector.blood` |

## Limits

- Read-only. There is no way to move a card, approve a contract or run a next action from the app; use the
  terminal for that.
- One project per app run, chosen at start. It does not follow the shell's working directory.
- Tested on Linux x86_64 only. The macOS and Windows code paths of bterm are still there but are not built
  or tested here.
- The view switch is left out of the bar when the window is too narrow for it (about 290 pt) and in the
  drop-down quick terminal. The shortcuts and the palette still work.
- If the platform gives the app no second thread, the views say "Refresh is unavailable" instead of
  blocking the window; `--snapshot-json` still works there.
- Quitting while an `agent-loop` command hangs waits for that one command, at most 20 seconds.
- `--ws` sessions and `--cmd` with `--screenshot` use bterm's single-pane runner and have no views.
- Supported owner output: board summary and card list with `schemaVersion` 1, workflow status with
  `schema_version` "1.0". Anything else is shown as an unsupported-schema error.
