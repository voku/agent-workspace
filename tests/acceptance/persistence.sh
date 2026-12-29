# Persistent sessions (AC-11, AC-12, AC-13): the real binary with a real window on a private X server (Xvfb).
#
# Sourced by run.sh, which provides AW, P, OUT, WORK and the real.toml config. Nothing here is a seam in the
# app: the window is opened, driven and closed with the shortcuts a user has (Ctrl+Shift+T new tab,
# Ctrl+Shift+O split right, Ctrl+Shift+E split down, Ctrl+Shift+Q quit) and the divider is dragged with the
# mouse. What happened is then read from three independent places: the tmux server (sessions, clients and
# their sizes), the state file, and the pixels of a screenshot.
#
# Each scenario has its own tmux socket name, tmux socket directory, HOME and XDG_STATE_HOME (the latter in the
# output directory), so the machine's own tmux server and saved layouts are never touched.

PS_TOOLS="Xvfb xdotool tmux import convert"
PS_SCREEN_W=1400
PS_SCREEN_H=900
PS_XVFB_PID=""

ps_missing_tools() {
  local missing="" tool
  for tool in $PS_TOOLS; do
    command -v "$tool" > /dev/null || missing="$missing $tool"
  done
  echo "${missing# }"
}

# Starts one X server for both scenarios. The server picks a free display number itself.
ps_display_start() {
  local file="$WORK/xvfb-display" i
  : > "$file"
  Xvfb -displayfd 3 -screen 0 "${PS_SCREEN_W}x${PS_SCREEN_H}x24" -nolisten tcp 3> "$file" > "$OUT/logs/xvfb.log" 2>&1 &
  PS_XVFB_PID=$!
  for i in $(seq 100); do
    [ -s "$file" ] && { export DISPLAY=":$(cat "$file")"; return 0; }
    kill -0 "$PS_XVFB_PID" 2> /dev/null || break
    sleep 0.1
  done
  ps_display_stop
  return 1
}

ps_display_stop() {
  if [ -n "$PS_XVFB_PID" ]; then
    kill "$PS_XVFB_PID" 2> /dev/null || true
    wait "$PS_XVFB_PID" 2> /dev/null || true
    PS_XVFB_PID=""
  fi
}

# ---- one scenario ------------------------------------------------------------------------------------------

# ps_enter <name>: private directories and names for one scenario. Call it in a subshell.
ps_enter() {
  PS_NAME="$1"
  PS_DIR="$OUT/persistence/$1"
  rm -rf "$PS_DIR"
  mkdir -p "$PS_DIR/state" "$WORK/home-$1/.config" "$WORK/tmux-$1"
  # The state files are kept as evidence. HOME only collects caches.
  export XDG_STATE_HOME="$PS_DIR/state" HOME="$WORK/home-$1" XDG_CONFIG_HOME="$WORK/home-$1/.config"
  unset XDG_CACHE_HOME XDG_DATA_HOME
  # A socket path has a length limit of about 100 bytes, so the socket directory is the short temporary one.
  export TMUX_TMPDIR="$WORK/tmux-$1"
  export AGENT_WORKSPACE_TMUX_SOCKET="aw-acc-$1-$$"
  export SHELL=/bin/sh
  unset WAYLAND_DISPLAY TMUX TMUX_PANE ENV
  PS_APP_PID=""
  PS_RUN=0
  trap ps_leave EXIT
}

# Whatever happened: no app, no tmux server and no socket stay behind.
ps_leave() {
  if [ -n "$PS_APP_PID" ] && kill -0 "$PS_APP_PID" 2> /dev/null; then
    kill "$PS_APP_PID" 2> /dev/null || true
    wait "$PS_APP_PID" 2> /dev/null || true
  fi
  ps_tmux kill-server 2> /dev/null || true
}

ps_tmux() { tmux -L "$AGENT_WORKSPACE_TMUX_SOCKET" "$@"; }

ps_say() { echo "[$PS_NAME] $*"; }

# ps_wait <seconds> <what> <command...>: polls until the command succeeds.
ps_wait() {
  local seconds="$1" what="$2" i; shift 2
  for i in $(seq $((seconds * 10))); do
    if "$@" > /dev/null 2>&1; then return 0; fi
    sleep 0.1
  done
  ps_say "timed out after ${seconds}s waiting for: $what"
  return 1
}

ps_state_file() { ls "$XDG_STATE_HOME"/agent-workspace/project-*.json 2> /dev/null | head -n 1; }

ps_session_count_is() { [ "$(ps_tmux list-sessions -F '#{session_name}' 2> /dev/null | wc -l)" -eq "$1" ]; }
ps_client_count_is() { [ "$(ps_tmux list-clients -F '#{client_session}' 2> /dev/null | wc -l)" -eq "$1" ]; }

# What identifies a session and the program in it: name, tmux's own id, creation time, pane and shell pid.
ps_sessions() { ps_tmux list-panes -a -F '#{session_name} #{session_id} #{session_created} #{pane_id} #{pane_pid}' | sort; }
# Which session each attached client shows, and at which size.
ps_clients() { ps_tmux list-clients -F '#{client_session} #{client_width}x#{client_height}' | sort; }

# ps_app_start <extra args...>: the app as a user starts it for this project.
ps_app_start() {
  PS_RUN=$((PS_RUN + 1))
  (cd "$P" && exec "$AW" --persist --project "$P" --config "$WORK/real.toml" "$@") \
    > "$PS_DIR/app-run$PS_RUN.out" 2> "$PS_DIR/app-run$PS_RUN.err" &
  PS_APP_PID=$!
  ps_say "run $PS_RUN: started the app, pid $PS_APP_PID"
}

ps_app_gone() { ! kill -0 "$PS_APP_PID" 2> /dev/null; }

# Keys go to the window under the pointer: there is no window manager on this display.
ps_key() { xdotool mousemove 300 300 key "$1"; }

# Quits with the shortcut and requires a clean exit without a prompt.
ps_app_quit() {
  local rc=0
  ps_key ctrl+shift+q
  ps_wait 15 "the app to exit after Ctrl+Shift+Q" ps_app_gone || return 1
  wait "$PS_APP_PID" || rc=$?
  ps_say "run $PS_RUN: the app exited with $rc"
  PS_APP_PID=""
  [ "$rc" -eq 0 ]
}

ps_shot() { import -window root "$1"; }

# The app draws some background colours a little darker than the program asked for (blue 0,135,255 arrives as
# 5,115,218), so a colour counts as found within this distance. The colours used are much further apart, and
# further from the theme's own colours, than that.
PS_FUZZ="15%"

# colour_pixels <png> <colour>: how many pixels have that colour.
colour_pixels() {
  convert "$1" -alpha off -fuzz "$PS_FUZZ" -fill black +opaque "$2" -fill white -opaque "$2" -format '%[fx:round(mean*w*h)]' info:
}
# colour_box <png> <colour>: "width height left top" of the area that has that colour.
colour_box() {
  convert "$1" -alpha off -fuzz "$PS_FUZZ" -fill black +opaque "$2" -fill white -opaque "$2" -format '%@' info: | tr 'x+' '  '
}

# ps_run_in <session> <command line>: types the line into the session's shell, through tmux and not the GUI.
ps_run_in() {
  ps_tmux send-keys -t "=$1:" -l "$2"
  ps_tmux send-keys -t "=$1:" Enter
}

heartbeat_advances() {
  local before after
  before="$(wc -l < "$1")"
  sleep 1.2
  after="$(wc -l < "$1")"
  ps_say "heartbeat lines: $before, then $after"
  [ "$after" -gt "$before" ]
}

# ---- AC-11 -------------------------------------------------------------------------------------------------

AC11_COLOUR="rgb(255,0,255)"

ac11_session_survives() (
  set -euo pipefail
  ps_enter ac11
  local job="$WORK/ac11-job" shots="$OUT/screenshots"
  mkdir -p "$job"
  # Prints a marker and a magenta block once, then only writes to a file. So magenta on the screen after the
  # restart can only be the earlier output, shown again from the session.
  cat > "$job/job.sh" << 'JOB'
#!/bin/sh
echo $$ > "$1/job.pid"
echo AC11-EARLIER-OUTPUT
i=0
while [ $i -lt 6 ]; do printf '\033[48;2;255;0;255m%40s\033[0m\n' ''; i=$((i + 1)); done
while :; do date +%s.%N >> "$1/heartbeat"; sleep 0.2; done
JOB

  ps_app_start
  ps_wait 20 "one attached client" ps_client_count_is 1 || return 1
  ps_session_count_is 1 || { ps_say "expected one session"; ps_sessions; return 1; }
  local session; session="$(ps_tmux list-sessions -F '#{session_name}')"
  ps_run_in "$session" "sh $job/job.sh $job"
  ps_wait 10 "the first heartbeat" test -s "$job/heartbeat" || return 1
  local job_pid; job_pid="$(cat "$job/job.pid")"
  local before; before="$(ps_sessions)"
  ps_say "session before quit: $before; heartbeat process $job_pid"
  ps_wait 10 "the magenta block on the screen" ac11_block_visible "$shots/ac11-1-before-quit.png" || return 1

  # A second persistent launch must not attach to, replace or alter the first app's sessions.
  local second_rc=0
  (cd "$P" && timeout 10s "$AW" --persist --project "$P" --config "$WORK/real.toml") \
    > "$PS_DIR/second-app.out" 2> "$PS_DIR/second-app.err" || second_rc=$?
  [ "$second_rc" -eq 1 ] || { ps_say "second app returned $second_rc, expected 1"; return 1; }
  grep -Fq 'another agent-workspace instance owns this layout' "$PS_DIR/second-app.err" || return 1
  ps_client_count_is 1 && [ "$(ps_sessions)" = "$before" ] || { ps_say "second launch changed sessions"; return 1; }
  ps_say "concurrent persistent launch refused without changing sessions"

  ps_app_quit || return 1
  ps_client_count_is 0 || { ps_say "a client is still attached after quit"; ps_clients; return 1; }
  [ "$(ps_sessions)" = "$before" ] || { ps_say "the session changed when the app quit:"; ps_sessions; return 1; }
  kill -0 "$job_pid" || { ps_say "the heartbeat process $job_pid died with the app"; return 1; }
  heartbeat_advances "$job/heartbeat" || { ps_say "the heartbeat stopped when the app quit"; return 1; }
  # The same screen without the app: the check for the block is not satisfied by anything else.
  ps_shot "$shots/ac11-2-app-closed.png"
  [ "$(colour_pixels "$shots/ac11-2-app-closed.png" "$AC11_COLOUR")" -eq 0 ] || { ps_say "magenta on the screen without the app"; return 1; }
  jq -e --arg s "$session" '[.windows[].tabs[].nodes[] | .Leaf? | select(. != null) | .session] == [$s]' "$(ps_state_file)" > /dev/null \
    || { ps_say "the state file does not name session $session"; return 1; }
  cp "$(ps_state_file)" "$OUT/json/ac11-state-after-quit.json"

  ps_app_start
  ps_wait 20 "one attached client after the restart" ps_client_count_is 1 || return 1
  ps_say "clients after restart: $(ps_clients)"
  [ "$(ps_tmux list-clients -F '#{client_session}')" = "$session" ] || { ps_say "the client is not attached to $session"; return 1; }
  [ "$(ps_sessions)" = "$before" ] || { ps_say "not the same session after the restart:"; ps_sessions; return 1; }
  kill -0 "$job_pid" || { ps_say "the heartbeat process $job_pid is gone after the restart"; return 1; }
  heartbeat_advances "$job/heartbeat" || { ps_say "the heartbeat stopped after the restart"; return 1; }
  [ "$(ps_tmux capture-pane -p -t "=$session:" | grep -c 'AC11-EARLIER-OUTPUT$')" -eq 1 ] \
    || { ps_say "the session's screen does not hold the earlier output exactly once"; return 1; }
  ps_wait 10 "the earlier magenta block on the screen after the restart" ac11_block_visible "$shots/ac11-3-after-restart.png" || return 1

  ps_app_quit || return 1
  ps_tmux kill-server
  ps_wait 5 "the heartbeat process to end with the tmux server" ac11_gone "$job_pid" || return 1
  ! ps_tmux list-sessions 2> /dev/null || { ps_say "the tmux server is still there"; return 1; }
  ps_say "ok"
)

# 6 rows of 40 cells are far more than this; a cursor or a glyph is far less.
ac11_block_visible() {
  ps_shot "$1"
  [ "$(colour_pixels "$1" "$AC11_COLOUR")" -ge 5000 ]
}

ac11_gone() { ! kill -0 "$1" 2> /dev/null; }

# ---- AC-12 -------------------------------------------------------------------------------------------------

# Colours of the 256-colour palette, so that it does not matter whether tmux passes 24-bit colour on.
AC12_LEFT="rgb(0,135,255)"
AC12_TOP="rgb(255,175,0)"
AC12_BOTTOM="rgb(0,215,95)"

# The layout as the state file describes it, without what may differ between two writes of the same layout.
ac12_layout() { jq -S . "$1"; }

ac12_leaves() { jq -r '.windows[].tabs[].nodes[] | .Leaf? | select(. != null) | .session' "$1"; }

ac12_state_has_leaves() { local f; f="$(ps_state_file)"; [ -n "$f" ] && [ "$(ac12_leaves "$f" | wc -l)" -eq "$1" ]; }

ac12_ratio_moved() {
  local f; f="$(ps_state_file)"
  [ -n "$f" ] && jq -e '.windows[0].tabs[1].nodes[0].Split.ratio | . > 0.55 and . < 0.9' "$f"
}

# ac12_boxes <png>: one line per painted pane with its box on the screen.
ac12_boxes() {
  local name colour
  for name in LEFT TOP BOTTOM; do
    colour="AC12_$name"
    [ "$(colour_pixels "$1" "${!colour}")" -ge 5000 ] || { echo "$name not-visible"; continue; }
    echo "$name $(colour_box "$1" "${!colour}")"
  done
}

# The three boxes are side by side and stacked as the split tree says, LEFT | (TOP over BOTTOM), and each
# fills its pane: between two boxes there is only the padding and the divider.
ac12_boxes_are_nested_split() {
  awk '
    { w[$1] = $2; h[$1] = $3; x[$1] = $4; y[$1] = $5 }
    END {
      across = x["TOP"] - (x["LEFT"] + w["LEFT"]); down = y["BOTTOM"] - (y["TOP"] + h["TOP"])
      ok = NR == 3 && across >= 0 && across <= 60 && down >= 0 && down <= 60 \
        && x["TOP"] == x["BOTTOM"] && w["TOP"] == w["BOTTOM"] \
        && y["LEFT"] == y["TOP"] && h["LEFT"] > h["TOP"] + h["BOTTOM"]
      exit ok ? 0 : 1
    }'
}

# ac12_painted <png> [min-left-width]: takes a screenshot and requires the three panes on it, completely painted.
ac12_painted() {
  local boxes
  ps_shot "$1"
  boxes="$(ac12_boxes "$1")"
  [[ "$boxes" != *not-visible* ]] && ac12_boxes_are_nested_split <<< "$boxes" \
    && [ "$(awk '$1 == "LEFT" { print $2 }' <<< "$boxes")" -ge "${2:-0}" ]
}

ac12_layout_restores() (
  set -euo pipefail
  ps_enter ac12
  local shots="$OUT/screenshots" json="$OUT/json"
  # Fills the pane with one colour, again whenever the pane is resized, and never returns to a prompt.
  cat > "$WORK/ac12-paint.sh" << 'PAINT'
#!/bin/sh
paint() { printf '\033[48;2;%s;%s;%sm\033[2J\033[H' "$1" "$2" "$3"; }
trap 'paint "$@"' WINCH
paint "$@"
while :; do sleep 0.2; done
PAINT

  # A size that is not the default 100x30, given only to the first run.
  ps_app_start --cols 120 --rows 34
  ps_wait 20 "the first pane" ps_client_count_is 1 || return 1
  ps_key ctrl+shift+t
  ps_wait 10 "the second tab's pane" ps_client_count_is 2 || return 1
  ps_key ctrl+shift+o
  ps_wait 10 "the pane of the split to the right" ps_client_count_is 3 || return 1
  ps_key ctrl+shift+e
  ps_wait 10 "the pane of the split below" ps_client_count_is 4 || return 1
  ps_wait 10 "the state file with four panes" ac12_state_has_leaves 4 || return 1

  # Leaves in the file's order: tab 1, then tab 2's left, top right and bottom right pane.
  local sessions; sessions="$(ac12_leaves "$(ps_state_file)")"
  local s_left s_top s_bottom
  s_left="$(sed -n 2p <<< "$sessions")"; s_top="$(sed -n 3p <<< "$sessions")"; s_bottom="$(sed -n 4p <<< "$sessions")"
  ps_run_in "$s_left" "sh $WORK/ac12-paint.sh 0 135 255"
  ps_run_in "$s_top" "sh $WORK/ac12-paint.sh 255 175 0"
  ps_run_in "$s_bottom" "sh $WORK/ac12-paint.sh 0 215 95"
  ps_wait 10 "three painted panes on the screen" ac12_painted "$shots/ac12-0-splits.png" || return 1

  # Drag the divider between the left pane and the right column to the right, so that the ratio to restore
  # is not the default one half.
  ac12_boxes "$shots/ac12-0-splits.png" > "$PS_DIR/boxes-default.txt"
  local divider_x target_x
  local left_w; left_w="$(awk '$1 == "LEFT" { print $2 }' "$PS_DIR/boxes-default.txt")"
  divider_x="$(awk '$1 == "LEFT" { l = $4 + $2 } $1 == "TOP" { r = $4 } END { print int((l + r) / 2) }' "$PS_DIR/boxes-default.txt")"
  target_x=$((divider_x + 170))
  xdotool mousemove "$divider_x" 300 mousedown 1 mousemove "$((divider_x + 60))" 300 mousemove "$target_x" 300 mouseup 1
  ps_wait 10 "the dragged ratio in the state file" ac12_ratio_moved || return 1
  ps_wait 10 "the left pane at least 100 px wider on the screen" ac12_painted "$shots/ac12-1-before-quit.png" "$((left_w + 100))" || return 1
  ac12_boxes "$shots/ac12-1-before-quit.png" | tee "$PS_DIR/boxes-before.txt"
  ps_clients | tee "$PS_DIR/clients-before.txt"
  ps_sessions > "$PS_DIR/sessions-before.txt"
  xdotool mousemove 300 300
  xdotool getmouselocation --shell | grep '^WINDOW=' > "$PS_DIR/window.env"
  ( . "$PS_DIR/window.env" && xdotool getwindowgeometry "$WINDOW" | grep -E 'Position|Geometry' ) | tee "$PS_DIR/window-before.txt"

  ps_app_quit || return 1
  ps_client_count_is 0 || { ps_say "clients are still attached after quit"; return 1; }
  ps_session_count_is 4 || { ps_say "expected four sessions to survive the quit"; ps_sessions; return 1; }
  local state; state="$(ps_state_file)"
  ac12_layout "$state" > "$json/ac12-layout-first-quit.json"
  # The file describes what was built: one window of 120x34, the second tab selected, a single pane in the
  # first tab, and in the second a dragged left/right split whose right side is split top/bottom.
  jq -e --arg root "$P" '
    .format_version == 1 and .root == $root and .is_project == true and (.windows | length) == 1
    and (.windows[0] | .cols == 120 and .rows == 34 and .view == "terminal" and .active_tab == 1 and (.tabs | length) == 2)
    and (.windows[0].tabs[0].nodes | length == 1 and (.[0] | has("Leaf")))
    and (.windows[0].tabs[1] as $t | $t.nodes[$t.root].Split as $outer
         | $outer.dir == "horizontal" and $outer.ratio > 0.55
         and ($t.nodes[$outer.first] | has("Leaf"))
         and ($t.nodes[$outer.second].Split as $inner
              | $inner.dir == "vertical" and ($t.nodes[$inner.first] | has("Leaf")) and ($t.nodes[$inner.second] | has("Leaf"))))
    and ([.windows[].tabs[].nodes[] | .Leaf? | select(. != null) | .session] | length == 4 and (unique | length) == 4)
  ' "$json/ac12-layout-first-quit.json" > /dev/null || { ps_say "the state file does not describe the layout that was built"; return 1; }

  # Second run: no size on the command line, everything comes from the state file.
  touch "$PS_DIR/restart.stamp"
  sleep 1.1
  ps_app_start
  ps_wait 20 "four attached clients after the restart" ps_client_count_is 4 || return 1
  # The clients settle on their sizes shortly after attaching.
  ps_wait 10 "every client at the size it had before" ac12_same_clients || { diff -u "$PS_DIR/clients-before.txt" <(ps_clients) || true; return 1; }
  ps_clients > "$PS_DIR/clients-after.txt"
  ps_sessions > "$PS_DIR/sessions-after.txt"
  diff -u "$PS_DIR/sessions-before.txt" "$PS_DIR/sessions-after.txt" || { ps_say "not the same sessions after the restart"; return 1; }
  ps_session_count_is 4 || { ps_say "the restart added or lost a session"; return 1; }
  ps_wait 10 "three painted panes on the screen after the restart" ac12_painted "$shots/ac12-2-after-restart.png" || return 1
  ac12_boxes "$shots/ac12-2-after-restart.png" | tee "$PS_DIR/boxes-after.txt"
  diff -u "$PS_DIR/boxes-before.txt" "$PS_DIR/boxes-after.txt" || { ps_say "the panes are not where they were on the screen"; return 1; }
  xdotool mousemove 300 300
  xdotool getmouselocation --shell | grep '^WINDOW=' > "$PS_DIR/window.env"
  ( . "$PS_DIR/window.env" && xdotool getwindowgeometry "$WINDOW" | grep -E 'Position|Geometry' ) | tee "$PS_DIR/window-after.txt"
  diff -u "$PS_DIR/window-before.txt" "$PS_DIR/window-after.txt" || { ps_say "the window does not have the size it had"; return 1; }

  ps_app_quit || return 1
  [ "$state" -nt "$PS_DIR/restart.stamp" ] || { ps_say "the second run did not write the state file"; return 1; }
  ac12_layout "$state" > "$json/ac12-layout-after-restore.json"
  diff -u "$json/ac12-layout-first-quit.json" "$json/ac12-layout-after-restore.json" \
    || { ps_say "the layout written after the restore differs from the one written at the first quit"; return 1; }

  ps_tmux kill-server
  ! ps_tmux list-sessions 2> /dev/null || { ps_say "the tmux server is still there"; return 1; }
  ps_say "ok"
)

ac12_same_clients() { [ "$(ps_clients)" = "$(cat "$PS_DIR/clients-before.txt")" ]; }

# ---- AC-13 -------------------------------------------------------------------------------------------------

# Magenta painted in the pane: visible on the terminal, hidden while Board or Workflow covers it.
AC13_COLOUR="rgb(255,0,255)"

ac13_magenta() {
  ps_shot "$1"
  colour_pixels "$1" "$AC13_COLOUR"
}

ac13_terminal_visible() {
  [ "$(ac13_magenta "$1")" -ge 5000 ]
}

ac13_view_covers_terminal() {
  [ "$(ac13_magenta "$1")" -eq 0 ]
}

ac13_state_view_is() {
  local f; f="$(ps_state_file)"
  [ -n "$f" ] && jq -e --arg v "$1" '.windows[0].view == $v' "$f" > /dev/null
}

# A loaded Board or Workflow picture of the demo project is much larger than the "Reading ..." placeholder
# (about 21 kB here, against 47 kB and more once the lanes or groups are drawn).
AC13_LOADED_MIN=35000

ac13_view_loaded() {
  ac13_view_covers_terminal "$1" && [ "$(stat -c %s "$1")" -ge "$AC13_LOADED_MIN" ]
}

# Wait until the Board or Workflow view covers the painted pane and has drawn the project.
ac13_wait_covered() {
  local png="$1" i
  for i in $(seq 100); do
    ac13_view_loaded "$png" && return 0
    sleep 0.1
  done
  ps_say "the view did not cover the pane and load the project on $png ($(stat -c %s "$png" 2> /dev/null || echo missing) bytes)"
  return 1
}

ac13_wait_terminal() {
  local png="$1" i
  for i in $(seq 50); do
    ac13_terminal_visible "$png" && return 0
    sleep 0.1
  done
  ps_say "the painted pane did not come back on $png"
  return 1
}

ac13_view_restores() (
  set -euo pipefail
  ps_enter ac13
  local job="$WORK/ac13-job" shots="$OUT/screenshots"
  mkdir -p "$job"
  cat > "$job/paint.sh" << 'PAINT'
#!/bin/sh
i=0
while [ $i -lt 8 ]; do printf '\033[48;2;255;0;255m%40s\033[0m\n' ''; i=$((i + 1)); done
while :; do sleep 0.2; done
PAINT

  tree_manifest "$P" "$OUT/trees/ac13-before.txt"

  ps_app_start
  ps_wait 20 "one attached client" ps_client_count_is 1 || return 1
  ps_session_count_is 1 || { ps_say "expected one session"; ps_sessions; return 1; }
  local session; session="$(ps_tmux list-sessions -F '#{session_name}')"
  local before; before="$(ps_sessions)"
  ps_run_in "$session" "sh $job/paint.sh"
  ac13_wait_terminal "$shots/ac13-0-terminal.png" || return 1

  ps_key ctrl+shift+b
  ac13_wait_covered "$shots/ac13-1-board.png" || return 1
  ps_wait 10 "the state file naming the Board view" ac13_state_view_is board || return 1

  ps_app_quit || return 1
  ps_client_count_is 0 || { ps_say "a client is still attached after quit"; ps_clients; return 1; }
  [ "$(ps_sessions)" = "$before" ] || { ps_say "the session changed when the app quit:"; ps_sessions; return 1; }
  ac13_state_view_is board || { ps_say "the state file does not keep the Board view"; jq . "$(ps_state_file)"; return 1; }
  cp "$(ps_state_file)" "$OUT/json/ac13-state-after-board-quit.json"

  ps_app_start
  ps_wait 20 "one attached client after the Board restart" ps_client_count_is 1 || return 1
  [ "$(ps_tmux list-clients -F '#{client_session}')" = "$session" ] || { ps_say "the client is not attached to $session"; return 1; }
  [ "$(ps_sessions)" = "$before" ] || { ps_say "not the same session after the Board restart:"; ps_sessions; return 1; }
  ac13_wait_covered "$shots/ac13-2-board-after-restart.png" || return 1
  ac13_state_view_is board || { ps_say "the restarted app did not keep the Board view"; return 1; }

  # The terminal is still behind the view: switching back shows the earlier paint, on the same session.
  ps_key ctrl+shift+y
  ac13_wait_terminal "$shots/ac13-3-terminal-after-board.png" || return 1
  [ "$(ps_sessions)" = "$before" ] || { ps_say "returning to the terminal changed the session"; return 1; }

  ps_key ctrl+shift+g
  ac13_wait_covered "$shots/ac13-4-workflow.png" || return 1
  ps_wait 10 "the state file naming the Workflow view" ac13_state_view_is workflow || return 1

  ps_app_quit || return 1
  ac13_state_view_is workflow || { ps_say "the state file does not keep the Workflow view"; return 1; }
  cp "$(ps_state_file)" "$OUT/json/ac13-state-after-workflow-quit.json"

  ps_app_start
  ps_wait 20 "one attached client after the Workflow restart" ps_client_count_is 1 || return 1
  [ "$(ps_sessions)" = "$before" ] || { ps_say "not the same session after the Workflow restart:"; ps_sessions; return 1; }
  ac13_wait_covered "$shots/ac13-5-workflow-after-restart.png" || return 1
  ac13_state_view_is workflow || { ps_say "the restarted app did not keep the Workflow view"; return 1; }

  ps_key ctrl+shift+y
  ac13_wait_terminal "$shots/ac13-6-terminal-after-workflow.png" || return 1

  ps_app_quit || return 1
  tree_manifest "$P" "$OUT/trees/ac13-after.txt"
  same_tree "$OUT/trees/ac13-before.txt" "$OUT/trees/ac13-after.txt" \
    || { ps_say "showing and restoring Board and Workflow changed the project"; return 1; }

  ps_tmux kill-server
  ! ps_tmux list-sessions 2> /dev/null || { ps_say "the tmux server is still there"; return 1; }
  ps_say "ok"
)
