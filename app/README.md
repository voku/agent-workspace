# agent-workspace (the native app)

A native terminal workspace with tabs and split panes, plus views of the Agent Loop project
you are working in: the **Board** (cards in lanes), the **Workflow** status (what needs you, what the
agent can continue), the **Evidence** of one task, where you also answer a pending decision, the **Learning** records of the
project, the **Code** with links between files, the **Setup** of the project, a left **Overview** of those items, and a right **Changes** panel with the diff of the checkout. It is written in [Blood](https://github.com/anomalyco/blood), entry point
`agent_workspace.main`, and is adapted from Blood's `apps/bterm` (see
[THIRD-PARTY-NOTICES.md](../THIRD-PARTY-NOTICES.md)). The terminal, tabs, splits, themes, settings and
command palette are bterm's.

Agent Loop owns the workflow. The app shows what the `agent-loop` CLI prints as JSON. It never reads cards or
`kanban.config.json` itself, never decides what a human has to do or which lane change is allowed, and never
runs a next action. It writes only when you confirm a sheet, and then through one `agent-loop` command.

A task from start to end:

1. **Board, New card:** a title and what is to be done. Select the card and move it to `READY`.
2. **Start agent:** a tab opens with your coding agent and the task. It plans the Contract.
3. The overview lists the task under "Needs you". Click it, read the Contract, approve it or ask for changes.
4. The agent works in its tab. Watch or review what it changes with **Ctrl+Shift+D**; click a line to see
   it in its file, and a name there to go where it is declared.
5. When a review report or a question waits for you, it is under "Needs you" again. Agent Loop closes the
   task and its card when the agent finishes it.
6. **Commit…** on the finished task, in **Evidence**, opens its change beside it and the sheet for your message.

## Building and running

    export PATH="$HOME/.blood/bin:$PATH" BLOOD_CC=clang-19
    blood test app
    blood build --dev agent_workspace.main -o build/agent-workspace

    build/agent-workspace                          # project = nearest .agent-loop at or above the working directory
    build/agent-workspace --project ~/code/shop    # name the project; the shell starts there too
    build/agent-workspace --project ~/code/shop --snapshot-json -          # what the views would show, as JSON
    build/agent-workspace --demo --project ~/code/shop --headless-mode board --screenshot board.png
    build/agent-workspace --demo --project ~/code/shop --headless-mode evidence --task SHOP-12 --screenshot evidence.png
    build/agent-workspace --demo --project ~/code/shop --headless-mode overview --screenshot overview.png
    build/agent-workspace --demo --dir ~/code/shop --headless-mode changes --screenshot changes.png
    build/agent-workspace --demo --project ~/code/shop --headless-mode everywhere --task UserSer --screenshot everywhere.png

The toolchain setup is in the [repository README](../README.md).

## The views

The bar at the top of every window has a switch: **Terminal | Board | Workflow | Evidence | Learning | Code**. Each window has its own
view; the terminal sessions keep running while another view is shown. **Ctrl+Shift+L** (Cmd+Shift+L on
macOS) opens a left overview beside whichever view is shown, **Ctrl+Shift+D** (Cmd+Shift+U on macOS) or the
**±** button the Changes panel on the right.

A number at a view says that something is waiting there. An orange one needs you: tasks that wait for your decision (**Workflow**),
records that wait for it (**Learning**), and **!** at **Evidence** when the task it shows is one of them. A grey one is only open and
may be the work of an agent: cards that are not done (**Board**), open Learning records, and at **±** the problems the last checks found. A bar without room for the
numbers leaves them out. An agent that waits in a terminal has its own hint in the bar (below).

- **Board:** one column per lane, in the owner's lane order, with the owner's counts. A card shows its id,
  title, priority, claim owner and the workflow group Agent Loop put it in, and **Board ≠ workflow** when Agent
  Loop reports that the two disagree; the detail panel says about what. A lane without cards is narrower than the
  others. A card that waits for you has a warm ground, here, in the Workflow and in the overview. Click a card for the detail
  panel: workflow status, the next action Agent Loop projects (shown, never run), the decision text when a
  human decision is needed, claim, sessions and the card fields. Lanes that do not fit are listed by name
  with their counts. **New card** creates a card. The panel has **Start agent**, **Edit card**, one **Move to** button
  for each lane agent-kanban allows from the card's lane, and **Archive as** (below). A project with several boards has their names in the
  header; a click shows that board (below).
- **Workflow:** the tasks in the owner's groups, in the order Agent Loop declares them (needs you, agent can
  continue, blocked, completed, unknown), each with its card's title, lane, revision and next action. A group
  without a task is left out. A group the app does not know is listed after these under the owner's name.
- **Evidence:** one task in depth. What your agent explains about the change stands above the decision: the logic of the
  code before and after as a diagram, what changes, and what is still open. Its reasons follow below the decision. A place
  such as `src/Discount.php:12` opens in the Code view. The text is the agent's, agent-loop only says whether it was
  written for the decision that is open now, and an explanation for an earlier one says so. It needs an agent-loop that
  knows `workflow explain --saved`. Without it, or when the agent saved none, the view starts with the decision. Then come the
  pipeline, the Contract, validation results, review findings, changed files, learning, recall, sessions and history. The pipeline of the current Run is drawn as a graph: a solid line is a
  route the Run took, with how often, and a dashed one is possible. In a narrow window the stages are listed
  instead. The history lists what Agent Loop, the board and Agent Learning recorded about the task, the newest
  first, over all Contract revisions; it says when a part could not be read or a time was not recorded. The files of the accepted change open in
  the Changes panel. A decision that the task waits for can be answered there (below). A
  task with an open Run has **Pause** and **Abandon** (below).
- **Learning:** every Finding, Proposal and note agent-learning keeps for the project, grouped by what each waits
  for, open ones first. A record shows its text, the task and the records it is linked to, what agent-learning found
  about it and what happened to it. One that waits for a person can be decided there (below).
- **Code:** a whole file with syntax colours and, for PHP, links between files (below).
- **Setup:** the settings of the project and its coding agents (below). It has no place in the switch: open it with the
  **Setup** button of the Workflow, **Agent Loop setup** in the settings of the app, or "Show Agent Loop Setup" in the
  command palette. After a project was set up, it opens by itself: the next step is the workflow for your coding agent.
- **Overview:** a toggleable left panel. At its top are the agents and which of them needs you
  ([below](#which-agent-needs-you)). Then it lists, from the same three JSON documents, tasks in
  `human_decision`, `blocked` and `runnable_or_repairable`, sessions nested on those tasks, and cards whose
  lane is `READY`. A click selects that card or task and opens its detail in the Board or Workflow, or in
  Evidence when it waits for a decision. When the window is too narrow for the panel
  plus a usable main area, the panel overlays the left of the window instead of shrinking the terminal.
  The open or closed state is stored with the rest of the layout when persistence is on.

- **Changes:** the diff of the checkout the focused pane is in, beside the terminal or any other view.
  *Uncommitted* compares with the last commit and includes files Git does not know yet; *Branch* compares with
  where the branch left `main` or `master` (the default branch of `origin` when it is known). *Last turn* is there once an
  agent worked in the checkout: it compares with the files as they were when the agent last began to work, so it shows what
  that turn changed, also when it was committed meanwhile. A turn that changed nothing does not hide the one before it. Git
  cannot tell who changed a file, so what you change in between is in it too. This needs an agent that reports what it does
  (below), and a turn begins with its first report. Code has syntax
  colours, and the words that differ in a changed line are marked. **◫** shows old and new lines side by side; the app remembers it.
  Each side then has only its own lines, a band between them leads from the old lines to the ones in their place, and while
  one side has nothing for a change, it waits for the other. A new or deleted file has only one side and takes the whole
  width. The arrows go to the previous and next
  change, also across files. A block of three lines or more that only moved, also to another file or with another
  indentation, is blue instead of red and green, and its first line says where it went or came from. A click on that
  shows the other place. A line that changed on the way stays red and green. **Open** and a click on a line show the file in the Code view, where you can edit it or open it in your own editor. Agent Loop's own records
  are listed after the code. What changes on disk shows within about half a second, and reading writes nothing, not even
  Git's index. **Commit…** and **Push…** are for a person (below).

### Searching and filtering

The Board and the Workflow have one search field and one set of quick filters, and switching between the two views
keeps them. Press `/`, use Find (`Ctrl+Shift+F`) or click the field, then type. Every word has to occur in the
id, title, summary, brief, assignee, external key or claim owner of a card, in any order and without regard to case. A
task is found by the texts of its card. **Enter** opens the first match, **Esc** empties the field.

| Quick filter | Shows |
|---|---|
| Needs you | what Agent Loop lists in `human_decision` |
| Open session | tasks with a session. That is no proof of a running agent. |
| Blocked | what Agent Loop lists in `blocked`, and cards in the `BLOCKED` lane |
| Board ≠ workflow | tasks for which Agent Loop reports a disagreement |

A quick filter shows how many cards or tasks it has and is left out when it has none. Without the workflow status
none is offered, and none hides anything. While a filter is on, each lane and group shows how many of its cards or
tasks match. In a window too narrow for all lanes, the lanes without a match give way to those with one.

### Search everywhere

Press **Shift twice**, as in PhpStorm, in any view and also while the terminal has the keyboard. Then type:

- a class, method, property, constant or function: a part of its name, its capitals (`US` finds `UserService`), or a class
  with its member (`UserService::find`, `Order.Total`);
- a file, with `:12` after it for a line;
- a task or card, by its title or id;
- an action of the app, such as `show board`, or a theme.

`Up` and `Down` choose a line, `Enter` or a click goes there, `Tab` and `Shift+Tab` keep only one kind, `Esc` closes. The last
line searches the text in all files. While names are still looked up, `Enter` waits for them and then goes to the first line;
a line you chose yourself opens at once. Before you type, the list has the files you opened last and the tasks that need you.

The names are what `agent-loop map symbols` prints, so they are those of the project's map, in the languages that **Setup** chose for
it: PHP, TypeScript and JavaScript, Blood, Go, Python, Rust, Java and Kotlin. Go, Python, Rust, Java and Kotlin need Universal Ctags
(`ctags`) on this computer, and **Setup** says when it is missing. A project adds another language with
[`map.readers`](https://github.com/voku/agent-loop/blob/main/docs/reference/non-php-projects.md#a-language-that-is-not-in-the-list) in `.agent-loop/init.json`.

The letter before a name is its kind: `C` class, `S` struct, `f` function and so on. In the Code view the search is for the checkout
of the shown file, everywhere else for the project. The line at the bottom says when there is no map, when names may be missing, or
when the installed Agent Loop does not know this command yet; everything else is found without it. The app only offers what is there: choosing a task shows it and changes nothing.

Both presses have to be short and without another key between them, so capital letters do not open it. `Ctrl+Shift+P` with
"Search Everywhere" opens it too, and a shortcut of your own can be set with `search_everywhere` in `[keys]`.

### Several boards

When the project's `kanban.config.json` names several boards, agent-kanban lists them (from 0.6.2) and the Board has one
button for each. The choice holds for every window and is remembered with persistent sessions; `--board <id>` chooses one
at the start. Until the new board was read, the old one stays, and its buttons still act on it. In a header too narrow
for all names, **Next board** goes through them. **New card** puts the card on the shown board. The Workflow always covers
every board.

### Board and workflow in line

When Agent Loop reports that a card says something else than the workflow, the Board has **Sync board** with the number of
such tasks. It writes nothing yet: it shows what agent-loop would do, and what it leaves to a person.

- A card follows its Run where nobody decided otherwise: one that waits while its work is going on moves to the lane of
  work, and one whose work is done goes to the archive or the last lane.
- A card that a person moved stays. So does one that someone holds. Each is listed with the reason, and a click on it leads
  to the task, where the buttons are to go on or to give it up.
- A card that a person archived while its Run is open ends that Run, as they decided.

**Sync board** in the sheet runs exactly the steps that were shown, and nothing when the board changed since then.

### Files of an earlier version

An update of agent-loop can need a new format of the board or of other saved files. Until then the board cannot be read. The
Board says so and has **Check the saved files…**: agent-loop lists which files it would change and why, and **Update files**
in the sheet runs `setup migrate`. Commit the result on its own. When the files are not the cause, the app says that too.

### The archive

A board with an `archiveDirectory` has an **Archive** button in its header. It shows the archived cards in place of the
lanes: the highest card number first, each with its disposition, the lane it came from and who archived it. The search
works there too. At most 200 cards are drawn; the list says so, and a search finds the others. Click a card for its text and
**Restore card**. **Back to the board** or Esc leads back. The archive is read only while a window shows it.

### Reading code and following names

**Ctrl+Shift+S** shows the Code view; pressed again, or with a click on **Go to file**, it asks for a file. Type parts of its
name, and `:120` after it for a line; `:120` alone goes to a line of the shown file. The files are those Git tracks or
would track.

Every file of the project that another view names is a link to it: the scope and the checks of a Contract, a decision,
review findings with their line, changed files, what a scope reaches, a card, a Learning record, a line of the Changes panel. In
the terminal, Ctrl+click on a path (Cmd+click on macOS) does the same. A name that is not a file of the project stays plain text, and so does a
bare word in lower case, such as `test`, inside a sentence.

In a terminal a path is a link in whatever a program prints: `src/a.go:12:5: undefined`, a line of `grep -n`, `git status` or a
patch, `a.php on line 12`, `Edit(src/a.go)` of an agent. It is looked up from the directory of the pane, then from the project,
and is a link only when the file exists. A file name without its directory, as in a stack trace, counts when only one file of
the project has it. A program that reads the mouse itself, such as `vim`, does not get a Ctrl+click on such a path.

**Ctrl+Shift+F8** goes to the next line of a file that the last command named, such as the next failed test or the next error of a
compiler, and **Ctrl+Shift+F7** to the previous one, from the terminal and from any view. Below the code stands which one it is and what
was printed. Another command starts at its first place again, and one that names no line of a file leads nowhere. Of a shell
that does not mark its commands the whole text counts, and of a program that uses the whole screen, or a kept session, what is shown.

**Find** (`Ctrl+F`) looks in the file that is shown, **Ctrl+Shift+F** in all files. From one field to the other the text you type
goes along. All files are those of the checkout that Git tracks or would track; the lines appear while you type. The text is taken as it
is, in any case, from two characters on. The lines are listed by file, Agent Loop's own records last; a click or `Enter` goes
to one, marks the text in that file, and `F3` goes on from there. Pressed again, the list is back where you left it, and typing starts
a new search. With a name chosen by `Tab` it starts with that name. It shows the first 1000 lines.

In a PHP file, move the pointer over a name:

- A click on a class, method, property or constant goes to its declaration. When agent-map found it only by its name, the
  possible places are listed below the code instead.
- A click on a declaration lists where it is used.

In a page, a stylesheet or a script (HTML, Twig, Smarty, Vue, Svelte, CSS, SCSS, Less, JavaScript, TypeScript) the files it loads
or imports are links. **Loaded by 2 files** at the bottom, or the key for the uses of a declaration, lists the files that load the
shown one. Where an address can mean several files they are listed, and one that leads nowhere is named at the bottom with the
reason.

For names in every language but PHP the app asks the **language server** of the language, the program other editors use for the same.
When one is on `PATH`, the line at the bottom offers it, for example **Follow names with gopls**. It starts on that click and not
before, because a language server can run code of the project, such as a build script. From then on:

- A click on any name goes to its declaration, and a click on a declaration lists where it is used. A server that does not know the
  uses gives way to the search in all files.
- **Structure** lists the declarations, also while you type.
- What is wrong is underlined, with the message behind the line. **2 problems** at the bottom lists them. It is about the text on
  screen, saved or not.
- **Search everywhere** finds the names of the project.

Known are `blood lsp`, `gopls`, `rust-analyzer`, `basedpyright`, `pyright`, `pylsp`, `typescript-language-server`, `jdtls`,
`kotlin-language-server`, `clangd`, `zls`, `ruby-lsp`, `lua-language-server` and `vscode-css-language-server`. Another one, or one that
shall start by itself, goes into [`language_servers`](#configuration). A server ends with the app, and after half an hour in which no
window showed one of its files.

In all of them:

- `Alt+Left` and `Alt+Right`, or the arrows at the top, go back and forward through the places you visited.

The strip at the right shows the whole file at once: green for new or changed lines and red where lines were deleted, both since the
last commit, and beside them the problems, the notes and the matches of a search. The thin line is the current line. A click on
the strip, or a drag, goes there. The diff in the Changes panel has the same strip.

The left column has the files of the checkout as a tree and below it, under **Structure**, the declarations of the shown
file with the number of known uses. The tree unfolds to the file you open. It lists files and does not rename or delete them. In a
window too narrow for it, use **Go to file**.

The tree shows where an agent works. A file that differs from the last commit has a colour and a letter: `A` new, `M` changed, `D`
deleted, `U` in conflict. The directories above it have the colour too, and a folded one the number of changed files in it. A dot
marks what changed within the last minute while you watch. **5 changed** above the tree shows only those files, and all of them again.

### Edit a file

**Edit**, `F4` or a double click on the text puts a caret into the file. What you know from other editors works: marking with the
mouse or with Shift, a double click for a word and a triple click for a line, copy, cut and paste (without a mark they take the
whole line), undo and redo. A new line keeps the depth and is one step deeper after an opening bracket, `Tab` and `Shift+Tab`
move lines in and out by the step the file uses, and an opening bracket brings its closing one. The bracket beside the caret and
the one that belongs to it are marked; those in strings and comments do not count. `Ctrl+click` follows a name. `Esc`
or **Done** goes back to reading; what is not saved stays.

`Ctrl+S` saves. Line breaks, the mode of the file and links stay as they were. A dot after the name marks a file with unsaved
changes, and you can go on to other files in the meantime: the line at the bottom leads back. Closing the window or the app asks first
when something would be lost. Links, notes, problems and the marks of changed lines belong to the file on disk, so they are
hidden until you save.

When an agent or another program changes the file while you edit it, its changes are taken into your text as one step that undo takes
back. When it changed the same lines, nothing is taken and nothing is overwritten: a line above the text lets you choose
between your text and the one on disk. Before writing, the file is read once more, so a save never replaces something you did not see.

When the app ends without being asked to, by a crash or with the desktop session, unsaved text is back at the next start in the same
project: a note names the files, and the Code view starts with one of them. Nothing is saved for you, and what changed on disk in the
meantime is handled as above. For this a copy of unsaved text is written once a second at most to
`$XDG_STATE_HOME/agent-workspace/unsaved`, which only you can read. It goes when you save, undo or close without saving.

A Markdown file has the button **Page**: headings, lists, tables, colored code and Mermaid diagrams (flowchart, sequence, class,
state and pie) instead of its text. **Text** goes back to it at the same place, and so does everything that needs the text: to
edit, to search in the file, its history and its authors. The page stays on from file to file. A link to a file of the project
opens that file here, at the line or heading it names, and so does the path of a file that stands there as `code`. A link to
the web opens in your browser, on a click only. Nothing is loaded from the web, so an image is shown as its description, and of
HTML only the words are shown.

For a new file, type its path into **Go to file** and press `Enter`; it is written with the first save, with the directories it
needs. Files that are not UTF-8 text, are larger than 2 MB or have lines of more than 4,000 bytes open in your own editor
instead, with `Shift+F4`.

**History** shows the commits that changed the file, newest first, also those under an earlier name, and below them the message of
the chosen one and what it changed. `Up` and `Down` choose a commit, the page keys move through its lines, `Esc` or **Code** goes
back. **Copy id** copies the full id of the commit. The lines stand side by side when the Changes panel is set so. The list
holds at most 300 commits and leaves merges out, and a new commit appears while you look. For what is not committed yet, use
the Changes panel.

**Authors** shows beside the line numbers who changed each line last and when, or that it is not committed. The line at the
bottom has the message of the commit the current line comes from, and the other lines of that commit are marked. A click on an
author opens the history at that commit. The authors stay on from file to file until **Hide authors**. While the text has
unsaved changes, and in a view with too little room for them, they are hidden.

Everything here also works without the mouse, with the shortcuts of the editor you know: choose PhpStorm, VS Code, Eclipse,
NetBeans or Sublime in Settings, Shortcuts, or at the top of the list that **Keys** opens in this view (`key_preset` in the
configuration, PhpStorm unless you choose).

| What | PhpStorm | VS Code | Eclipse | NetBeans | Sublime | Name in `[keys]` |
| --- | --- | --- | --- | --- | --- | --- |
| Go to file | `Ctrl+N`, `Ctrl+Shift+N` | `Ctrl+P` | `Ctrl+Shift+R` | `Alt+Shift+O` | `Ctrl+P` | `go_to_file` |
| Files opened before | `Ctrl+E` | `Ctrl+E` | `Ctrl+E` | `Ctrl+Shift+E` | `Ctrl+E` | `recent_files` |
| Search everywhere: classes, methods, files, tasks and actions | `Ctrl+Alt+Shift+N` | `Ctrl+T` | `Ctrl+Shift+T` | `Ctrl+O` | `Ctrl+Shift+R` | `search_everywhere` |
| Find in all files, first for the chosen name | `Ctrl+Shift+F` | `Ctrl+Shift+F` | `Ctrl+H` | `Ctrl+Shift+F` | `Ctrl+Shift+F` | `search_all_files` |
| Every action by its name | `Ctrl+Shift+A` | `Ctrl+Shift+P`, `F1` | `Ctrl+3` | `Ctrl+I` | `Ctrl+Shift+P` | `toggle_command_palette` |
| Read the data of Agent Loop again | `Ctrl+Shift+R` | `Ctrl+Shift+R` | `F5` | `Ctrl+Shift+R` | `F5` | `refresh_agent_loop` |
| Commit the files chosen in the Changes panel | `Ctrl+K` | `Ctrl+K` | `Ctrl+Alt+K` | `Ctrl+K` | `Ctrl+K` | `commit` |
| Back to the terminal | `Alt+F12` | ``Ctrl+` `` | `Ctrl+Shift+Y` | `Ctrl+Shift+Y` | ``Ctrl+` `` | `show_terminal` |
| Next line of a file that the last output of the terminal names | `Ctrl+Alt+Down` | `F8` | `Ctrl+.` | `Ctrl+.` | `F8` | `next_place` |
| Previous line of a file in the last output | `Ctrl+Alt+Up` | `Shift+F8` | `Ctrl+Shift+F7` | `Ctrl+Shift+F7` | `Shift+F8` | `previous_place` |
| Files: go to the tree, again to hide it | `Alt+1` | `Ctrl+Shift+E` | `Alt+1` | `Ctrl+1` | `Alt+1` | `show_file_tree` |
| Structure: the declarations of this file | `Alt+7`, `Ctrl+F12` | `Ctrl+Shift+O` | `Ctrl+O` | `Ctrl+7` | `Ctrl+R` | `show_structure` |
| Go to line | `Ctrl+G` | `Ctrl+G` | `Ctrl+L` | `Ctrl+G` | `Ctrl+G` | `go_to_line` |
| Find in this file | `Ctrl+F` | `Ctrl+F` | `Ctrl+F` | `Ctrl+F` | `Ctrl+F` | `find_in_file` |
| Next match | `F3` | `F3` | `Ctrl+K` | `F3` | `F3` | `next_match` |
| Previous match | `Shift+F3` | `Shift+F3` | `Ctrl+Shift+K` | `Shift+F3` | `Shift+F3` | `previous_match` |
| Go to the declaration of the name; on a declaration, list its uses | `Ctrl+B` | `F12` | `F3` | `Ctrl+B` | `F12` | `go_to_declaration` |
| List the uses of the declaration the current line is in | `Alt+F7` | `Shift+F12` | `Ctrl+Shift+G` | `Alt+F7` | `Shift+F12` | `find_usages` |
| Previous declaration | `Alt+Up` | `Ctrl+Alt+Up` | `Ctrl+Shift+Up` | `Alt+Up` | `Alt+Up` | `previous_declaration` |
| Next declaration | `Alt+Down` | `Ctrl+Alt+Down` | `Ctrl+Shift+Down` | `Alt+Down` | `Alt+Down` | `next_declaration` |
| Back | `Alt+Left`, `Ctrl+Alt+Left` | `Alt+Left`, `Ctrl+Alt+-` | `Alt+Left` | `Alt+Left` | `Alt+Left`, `Alt+-` | `go_back` |
| Forward | `Alt+Right`, `Ctrl+Alt+Right` | `Alt+Right`, `Ctrl+Shift+-` | `Alt+Right` | `Alt+Right` | `Alt+Right`, `Alt+Shift+-` | `go_forward` |
| Show this file in the tree | `Alt+F1` | `Alt+F1` | `Alt+Shift+W` | `Ctrl+Shift+1` | `Alt+F1` | `show_in_tree` |
| History of this file, again for its code | `Alt+9` | `Alt+9` | `Alt+9` | `Alt+9` | `Alt+9` | `file_history` |
| Who changed each line, again to hide it | `Alt+8` | `Alt+8` | `Alt+8` | `Alt+8` | `Alt+8` | `line_authors` |
| Markdown as a page, again for its text | `Alt+0` | `Ctrl+Shift+V` | `Alt+0` | `Alt+0` | `Alt+0` | `markdown_page` |
| Edit this file here, again to stop | `F4` | `F4` | `F4` | `F4` | `F4` | `edit_here` |
| Open in your own editor at the current line | `Shift+F4` | `Shift+F4` | `Shift+F4` | `Shift+F4` | `Shift+F4` | `open_in_editor` |
| Save the file that is edited | `Ctrl+S` | `Ctrl+S` | `Ctrl+S` | `Ctrl+S` | `Ctrl+S` | `save_file` |
| Undo | `Ctrl+Z` | `Ctrl+Z` | `Ctrl+Z` | `Ctrl+Z` | `Ctrl+Z` | `undo` |
| Redo | `Ctrl+Shift+Z` | `Ctrl+Y`, `Ctrl+Shift+Z` | `Ctrl+Y`, `Ctrl+Shift+Z` | `Ctrl+Y`, `Ctrl+Shift+Z` | `Ctrl+Y`, `Ctrl+Shift+Z` | `redo` |
| Make a comment of the lines, or the other way round | `Ctrl+/` | `Ctrl+/` | `Ctrl+/` | `Ctrl+/` | `Ctrl+/` | `toggle_comment` |
| Double the line or the selection | `Ctrl+D` | `Alt+Shift+Down` | `Ctrl+Alt+Down` | `Ctrl+Shift+Down` | `Ctrl+Shift+D` | `duplicate_line` |
| Delete the line | `Ctrl+Y` | `Ctrl+Shift+K` | `Ctrl+D` | `Ctrl+E` | `Ctrl+Shift+K` | `delete_line` |
| Move the line up | `Alt+Shift+Up` | `Alt+Up` | `Alt+Up` | `Alt+Shift+Up` | `Ctrl+Shift+Up` | `move_line_up` |
| Move the line down | `Alt+Shift+Down` | `Alt+Down` | `Alt+Down` | `Alt+Shift+Down` | `Ctrl+Shift+Down` | `move_line_down` |
| Go to the bracket that belongs to this one | `Ctrl+Shift+M` | `Ctrl+Shift+\` | `Ctrl+Shift+P` | `Ctrl+[` | `Ctrl+M` | `go_to_bracket` |
| Show these shortcuts | `F1` | `Shift+F1` | `Ctrl+Shift+L`, `F1` | `F1` | `F1` | `show_shortcuts` |

These are the same in every preset:

| Keys | What they do |
| --- | --- |
| `Shift`, `Shift` | Search everywhere, see above |
| `/` | Find in the file, while reading |
| `Up`, `Down`, `Page Up`, `Page Down`, `Home`, `End` | Move the current line, or in the tree and the declarations the row; `Enter` opens it |
| `Tab`, `Shift+Tab` | Next and previous name that leads somewhere; `Left` and `Right` stay on the line |
| `Enter` | Go to where the chosen name leads; on a declaration, list its uses |
| `Ctrl+Shift+C` | Copy the path with the line; while editing, the marked text |
| `Esc` | Close the list or the shortcuts, back to the code, stop editing, then to the view before |

The keys of a preset count in the views and come before those of the table in [Keys](#keys): with Eclipse, `Ctrl+Shift+T` is
"open type" there and still a new tab in the terminal. The terminal itself keeps every key for the program that runs in it.
Go to file, the files opened before, search everywhere, the palette, refresh and commit work from every view, the others only in the
Code view; there, `Alt+1` is the tree, and in every other view it is the first tab. On macOS it is `Cmd` in place of `Ctrl`,
except: PhpStorm has `Cmd+O` and `Cmd+Shift+O` for files, `Cmd+Alt+O` for search everywhere and `Cmd+L` for the line; the tree is
`Cmd+1` instead of `Alt+1`, and PhpStorm's structure `Cmd+7`; and VS Code's `Ctrl+Alt+-` and `Ctrl+Shift+-`, and `Ctrl+G` of VS Code,
NetBeans and Sublime keep `Ctrl`. A key of your own in `[keys]`,
for example `"ctrl+j" = "go_to_declaration"`, comes before all of them.

The line at the bottom says when something is missing: no project map yet, a file the map does not have, or one that
changed since. A click on the directory beside the name of the file copies `path:line`, for example for your agent, and one on the
name asks for another file. Lines that are not committed yet are marked beside their numbers. The file is read again while it is
shown. Files over 2 MB and binary files are not shown.

### What the views say about their data

The Board, the Workflow and the Overview say where their data comes from, and they show failures instead of
hiding them: a command that could not be started, timed out, printed something that is not JSON, or printed
a schema version or shape the app does not know. The Board and Workflow also show how old the data is. The
exit code is shown with the source. A zero exit code alone is never treated as success, and a non-zero exit
with valid owner JSON is still shown as that JSON. Values the app does not know are shown as they are, as
unknown.

### Where the data comes from

These commands, run with the project root as the working directory, without a shell:

    agent-loop board summary --format=json [--board=<id>]
    agent-loop board render --format=json [--board=<id>]
    agent-loop workflow status --all --details --format=json      # without --details up to agent-loop 0.28
    agent-loop board render --archived --format=json [--board=<id>]   # only while the archive is shown

The executable is `agent_loop_bin` from the config if set, else `<project>/vendor/bin/agent-loop` or
`<project>/tools/agent-loop/vendor/bin/agent-loop` if that file exists and the project is trusted (below), else a bundled owner launcher beside the Linux executable
(if present), else `agent-loop` from `PATH`. Each command has 20 seconds.

The Evidence view adds, for the selected task only:

    agent-loop workflow status <task> --details --format=json
    agent-loop workflow report <task> --format json
    agent-loop workflow history <task> --format json
    agent-loop workflow explain <task> --saved --format json      # what the agent explains about the change
    agent-loop workflow propose <task> --draft --format json
    agent-loop workflow scope <task> --format json                # only with a Contract
    agent-loop workflow context <task> --explain --format json    # only with a Contract
    git diff <base commit> <accepted tree>          # only when the report names an accepted state
    git config --get user.name                      # the name offered in a sheet; also read with the board

The Learning view adds:

    agent-loop learn overview --format json
    agent-loop learn show <record> --format json                  # the chosen record

They need agent-learning 0.28.1 or newer; with an older one the view says so.

While a Changes panel is open, this is read with the board:

    agent-loop pipeline status --all --format=json

The Code view reads the file itself, and adds:

    git ls-files -z --cached --others --exclude-standard
    git status --porcelain=v1 -z --no-renames --untracked-files=all --ignore-submodules=dirty
    git log --follow --name-status -z -- <file>                  # only while the history of a file is open
    git blame --incremental -- <file>                            # only while the authors of the lines are shown
    git diff <commit before> <commit> -- <file>                  # only for the commit that is chosen there
    git grep --untracked -I -i -F -n -z -e <text>                 # only for a search in all files
    agent-loop map file-links <file> --format=json                # only for a file it can answer for, when its text changed
    agent-loop map symbols <name> --limit=60 --format=json        # only while a name is typed in Search everywhere

The links need agent-map 0.26.26 or newer, and 0.26.29 for files that are not PHP; with an older one the view says so and shows the file without them.

The kernel reports changes in a checkout that is shown (`inotify` on Linux), so it is read when something happened and
otherwise every 15 seconds. What `.gitignore` names is not watched. Where watching does not work, as on some network drives, when
the system's limit for watched directories is reached, or in a linked worktree, whose index lies elsewhere, it is read every three
seconds. To watch more directories, raise `fs.inotify.max_user_watches`.

These are read for the project, every five seconds and after a change while the Changes panel or the Code view is open, otherwise
every 30 seconds for the numbers in the bar, as are the board, the workflow and `learn overview` outside their views:

    agent-loop line-notes list --format=json
    agent-loop analyzers list --format=json [--workspace=<checkout>]
    agent-loop analyzers run --format=json [--workspace=<checkout>]   # only after a click on "Run checks"

The Changes panel needs no project. To read, it runs `git rev-parse`, `symbolic-ref`, `merge-base`, `config`, `diff`,
`ls-files`, `check-attr`, `for-each-ref`, `remote` and `rev-list` in the checkout. When an agent begins to work, also `diff-files`,
`update-index` and `write-tree`, with a copy of the index and a directory for new objects in the app's state directory
(`$XDG_STATE_HOME/agent-workspace/turns`), so the project's own index, branches and objects stay as they are. That directory
holds the text of changed files and of files Git does not know yet, unless they are ignored or larger than 1 MB, and only you can
read it. Two states are kept for each checkout, and one that was not used for two weeks is removed. External diff programs, text conversion, filters, hooks, the file
system monitor and fetching are off, so a repository's own configuration starts nothing. For that reason a file
with a filter, such as one in Git LFS, is named without its lines, and a submodule is listed only when its commit
changed. A confirmed sheet runs these, and they do start the programs of the repository:

    git --literal-pathspecs add --intent-to-add -- <new files>    # taken back when the commit is refused
    git --literal-pathspecs commit --only --message=<message> -- <files>
    git push --no-follow-tags [--set-upstream] -- <remote> <branch>:<branch there>

### Creating, editing and moving a card

    agent-loop board card create --generate-id --title=<title> [--brief=<what is to be done>]
    agent-loop board card update <id> [--<field>=<new text>...] [--clear=<field,...>] --expected-revision=<the card's revision>
    agent-loop board card move <id> --to=<lane> --actor=<you> --expected-revision=<the card's revision>

In a project with several boards each also names the shown one with `--board=<id>`.
Each runs only after you confirm its sheet. **Edit card** offers title, what is to be done, summary, next step,
validation and priority, and sends only what you changed; to empty a field, delete its text (from agent-kanban
0.6.1). agent-kanban decides what a lane needs: a `READY` card must say what is to be done.

The lanes offered are the `transitions` of `board summary`. An agent-kanban that does not report them (before
0.6.0) gets no move buttons. agent-kanban checks each edit and move and refuses it when the card has changed since
it was shown.

### Syncing the board

    agent-loop workflow sync-board --format=json                          # what it would do
    agent-loop workflow sync-board --apply=<digest of what was shown> --format=json

The second one runs only after you confirm the sheet. The rules are agent-loop's; an agent-loop without this command says so.

### Archiving a card and bringing it back

    agent-loop board card archive <id> --disposition=<completed|dropped> --by=<you> --expected-revision=<the card's revision>
    agent-loop board card restore <id> --by=<you> --expected-revision=<the card's revision>

**Archive as completed** or **dropped** takes a card off the board in your name. When its task has an open Run, that is
your decision to end it: at its next command agent-loop retires the Run as done on your word, without validation, review
or Learning, or as abandoned. Until then the Workflow lists the task as blocked and says why. **Restore card** brings the
card back to the lane it was in; a Run that has ended stays ended.

Both need agent-kanban 0.6.3, which says in `hasArchive` whether the board has an archive. Without it there are no buttons.

### Pausing and abandoning a task

    agent-loop board card move <id> --to=<lane> --actor=<you> --expected-revision=<the card's revision>
    agent-loop workflow retire <task> --run <run> --status abandoned --reason <reason> --by <you>

**Pause** moves the card out of work in your name; on the default board that is `BLOCKED`. agent-loop then
continues nothing for the task until you choose **Continue the task** or **Give the task up**, which the Evidence
view shows as its decision. **Abandon** ends the Run for good; the code and the card stay as they are. Neither stops
a program: an agent at work stops at its next `agent-loop` command. To stop it at once, use its own tab.

Both buttons come from `human_actions` of `workflow status`, which names the lane and the Run. An agent-loop that
does not report it (before 0.26.0) gets no buttons.

### Writing and changing a Contract

    agent-loop workflow propose <task> --replaces=<shown revision|none> [--replan-rejected=<revision>] --by=<you>
        --goal=<text> --scope=<path>... --validation=<command>... [--acceptance=<text>...] [--non-goal=<text>...]

**Write a Contract**, **Change** and, after a rejection, **Plan again** in the Evidence view open a sheet with the Contract as
it is, one entry in each line. What you save is the next revision. It approves nothing: the revision waits for a decision
like one an agent wrote. agent-loop refuses it when there is a newer revision than the one the sheet showed. A session on
the old revision ends, and the sheet says so. Fields the sheet does not have stay as they are. A Contract with an entry of
several lines is changed in a terminal, because the sheet could not send it back unchanged.

The Contract lists what changed since the revision before. **What this scope reaches** names the files outside the scope
that can notice a change inside it, as far as the project map covers them. **Why this context** lists the rules, guidance
and earlier cases Recall took or left out, with its reason, and says when it was compiled for an earlier revision. Except
for the changes, this needs agent-loop 0.26.2 or newer. With an older one the Contract says so in place of the button,
and the two parts are left out.

### Committing and pushing

An agent need not commit: whether it may is a setting of Agent Loop (`git_actions`), and while a task's pipeline runs,
agent-loop forbids it. In the Changes panel you do it yourself, after you saw what is in it.

*Uncommitted* has a box for each file. Changed files are chosen, files Git does not know yet are not, and the box below the
list chooses all. **Commit…** (`Ctrl+K` in a view, `Ctrl+Alt+K` with Eclipse's keys) opens a sheet with the files, the branch, the new files that are left out
and a field for the message. Enter starts a new line in it; **Commit** or `Ctrl+Enter` commits, **Commit and push** or
`Ctrl+Shift+Enter` also pushes. **Push…** shows the commits the remote does not have and the branch they go to.
A clone of one branch (`git clone --depth 1`) records nothing about the others, so for them the app shows no number and says that
some of the commits may be there already.

- What you saw is what is committed. The app reads the checkout once more; when a chosen file, the commit or the branch is
  another one by then, it commits nothing and says so. Something else you staged stays staged and is not part of it.
- Git runs as in a terminal: under the name it is configured with, with the hooks, filters and signing of the repository. When a hook
  refuses, the sheet shows what it said and keeps your message, also after you closed it. The app waits up to five minutes.
- When agent-loop says that a task forbids a commit, the sheet says so with its reason. It does not know which checkout a task
  works in, so the decision is yours.
- A push goes to the branch Git is configured to push to, else to the same name on `origin` or the only remote. It never
  overwrites commits and sends no tags. When only the push fails, the commit stays and the sheet offers the push again.
- Git cannot ask you anything here. Settle a password, a passphrase or a new host key in a terminal once. Merging, amending and
  reverting are also done there.

**Suggest** lets your coding agent write the message. It gets the changes of the chosen files as the panel shows them, what you wrote
so far, the last five messages for their style, and the project's `developer-communication` skill when it is installed
(`voku/agent-skills`, which comes with Agent Loop). The line beside the button names the agent before anything is sent. Lines such as
`Co-Authored-By: …` are neither sent nor taken over, and of a large change only the first 60 KB are sent.

- The answer replaces the text in the field and `Ctrl+Z` brings yours back. Nothing is committed until you do it.
- A change seldom says why it was made. Where the agent found no reason it writes `[why?]`, and the commit waits until you wrote one.
- Sections that most of the last messages have, such as `WHY:`, are asked for, because a hook may refuse a message without them.
- It uses `agent` from the [configuration](#configuration) when that is Claude Code or Codex, else the one of them that is installed. Each is
  called once in your home directory, Claude Code without tools and Codex in its read-only sandbox, under your own login. Codex was only tried without a login.
  For any other tool, name a command in `commit_message`. Without one of these there is no button.

### Notes and problems on lines

A click on a line number in the Changes panel or the Code view opens a sheet for a note to the agent. The note stands below its
line in the panel and behind it in the Code view. agent-loop keeps it and says where its line is now, also after the file changed;
when that is not certain, the note is only in the list. A note approves nothing and stops nothing.

**Run checks** runs the analyzers of the project through agent-loop and puts what they found on the same lines: PHPStan, TypeScript,
ESLint, Stylelint, html-validate, Ruff, mypy, `go vet`, Cargo, Blood, or whatever the project names in its `analyzers` setting.
They run in the checkout the panel shows, and only when you click. The strip says how many notes and problems there are, which check
failed, and whether files changed since. **List** shows all of them, also those in files the change does not touch.

**Send to agent** writes a request into the terminal of the task the notes belong to, else into the one in front. It names the
commands that print the notes and problems. You press Enter. While that agent waits for an answer from you, nothing is written.

This needs an agent-loop with `line-notes` and `analyzers`. With an older one the strip is not there.

### Starting a coding agent

**Start agent** opens a tab in the project and runs your agent there with one prompt: work on this task, follow
what `agent-loop enter` returns, and never decide for you. The prompt has the task's id and nothing else from the
card. The agent is `agent` from the config. Without it, the app looks for `claude`, `codex`, `agy`, `opencode`, `pi`, `gemini`
and `copilot` on `PATH`: a single one is started at once, and of several you choose one in the row that opens below the button.
It runs with your permissions and its own settings, like one you start yourself. The app does not read what
it prints. When it ends, your shell starts in the tab, without the app's shell integration: the Changes panel
stays on the project there when you change the directory.
While that tab is open, the task has **Go to its tab** as well. The tab stays when the agent ends, so the button says where
the agent was started, not that it still works.

### Which agent needs you

Run `claude`, `codex`, `agy`, `pi` or any other agent in a tab as you always do. Current versions tell the terminal how they
are, and the app shows it without any setting:

- While an agent waits for you and its pane is not on the screen, the bar says **1 agent needs you**, or only the number
  where the tabs need the room. A click, or `Ctrl+Shift+I` (`Cmd+Shift+I` on macOS),
  goes to it, and once more to the next one. The tab it runs in has a dot in the same colour.
- When an agent is done, or failed, in a tab you do not see, that tab gets a ring and the bar says **1 finished**. Looking at the
  pane removes the mark.
- The overview lists the programs **In your tabs** with their state and, in their own words, what they ask for or did.
- A task you started with **Start agent** has **Its agent needs you** instead of **Go to its tab** while that agent waits.

The programs say this with the [Program Status Protocol](https://www.superlogical.com/rex/docs/build/program-status) (OSC 7501).
It has the states idle, working, waiting (for a permission, an answer or a login), done and failed, and the program decides which
one is true. The app reads nothing from the text in a terminal. Build tools use it too, so a long
`docker compose` in another tab is in the same list.

| Agent | Reports since | Tried with this app |
|---|---|---|
| Claude Code | 2.1.295 | 2.1.358 |
| Codex CLI | 0.163.0 | only its start |
| Antigravity CLI (`agy`) | 1.4.0 | no |
| pi | 1.1.0 | 1.12.0 |
| OpenCode | 2.2.0 | no |
| GitHub Copilot CLI | 1.0.106 | no |

The middle column is from the list at [areweosc7501yet.com](https://areweosc7501yet.com/). In a persistent session tmux 3.4 does not
pass the reports on; there the bell and the list below remain.

What worked or waited is forgotten when the shell shows its next prompt, which needs the app's shell integration, or when the pane
ends.

**The sessions of Claude Code** are listed above the tabs, also those that run elsewhere, when `claude` is on `PATH`: first
those that need you, then the working and the idle ones, and the three newest finished ones. It works outside an Agent Loop
project too. With several windows, one that another window shows is not counted, and going to it brings its tab to the front
there. A background session has no pane, so it opens in a new tab with
`claude attach <id>`. The app remembers that tab as this agent's, also when you look at another one inside it. An agent in
another terminal program is listed with its folder, and a click does nothing.

This list is what `claude agents --json --all` prints, run without a shell in your home directory with 10 seconds. It is read
every `loop_refresh_secs` seconds, when the overview is opened, when you go to an agent and with a refresh. Where the program in a
pane reports itself, its word counts, because it comes at once. The app does not read
the files of Claude Code. A state it does not know is shown as it is, and a list it cannot read as
an error. A session is found in a pane by the terminal device both have, which only Linux tells: elsewhere the list is
the same, but only a background session can be opened.

### Any program can call you

A program that does not report itself can still ring the bell or send a notification (OSC 9, OSC 777 or Kitty's). While its
pane is not in front of you, its tab gets a ring, the bar says **1 notification**, and the overview lists the tab with the text. A click,
or `Ctrl+Shift+I`, goes there, after the agents that wait. Looking at the pane removes the mark. A notification with a text also goes
to the desktop. It says that the program called, not that it still waits. For a pane whose Claude Code session is in the list
above, the bell adds nothing: the list says how it is, also when no report arrives, as in a persistent session.

A program knows that nobody looks when the terminal tells it (focus reporting). The app does so for a pane in another
tab, window or split, and behind the Board or any other view.

### Answering a decision

In the Evidence view, a choice that the app can send has a button. It opens a sheet with the question, the
effect, what the answer is bound to, a field for the reason or answer when one is needed, and the name to
record. Nothing is sent before you press the button of the sheet or `Ctrl+Enter`; Enter alone sends nothing. The
arrow keys, `Home`, `End` and `Delete` work in every field, with `Ctrl` by word and with `Shift` to mark text. Copy, cut, paste,
undo and redo have their usual keys. The fields for searching and filtering have the same keys.

When the agent has explained the change, that explanation stands first, and the question with its buttons stays in a line at the
bottom until you answered. The effect of each choice is in the box below the explanation and in its sheet. Once the decision is
made, the explanation stands below the steps of the current Run, so that you see first what happens now.

| Decision | Choices with a button |
|---|---|
| Contract approval | Approve, Request changes, Reject, Abandon |
| Contract question | Answer, Waive, Request changes, Reject |
| Rejected Contract | Retire the task |
| Execution attention | Answer and resolve, Resolve, Authorize repair, End the Run |
| Paused or unwanted task | Continue the task (when it is paused), Give the task up |
| Review report | Acknowledge, with the findings of the report above it |

Every other choice is shown with its text and taken in a terminal, as is any decision type the app does not
know. The app builds the command from the fields Agent Loop reports (revision, digest, HEAD commit, question
or attention id), never from the command text shown for a choice. Agent Loop refuses an answer when one of
those changed in the meantime; its message appears in the sheet. After every answer the task is read again,
and only that shows whether it counted.

### Deciding about a Learning record

A record in the Learning view has a button for each decision agent-learning accepts in its status, as far as the
sheet can ask for everything the decision needs:

| Record | Choices with a button |
|---|---|
| Finding | Confirm (with its conclusion), Mark as wrong, Reject, Archive, Mark as superseded |
| Proposal | Approve, Reject, or Close without a change when it asks for none |

The rest is named as "Only in a terminal", for example recording that a Proposal was applied, which needs the commit
and its checks. So is every decision about a record whose text is too long for the sheet to show all of it. The sheet
names the revision of the record that was shown, and agent-learning refuses the decision when the record changed since.
Approving a Proposal changes no file.

### Setting up a project

Where no project is found, the views offer **Set up Agent Loop here**. The app asks for the prefix of the cards, shows what
`setup scaffold` would create at the top of the Git repository, and creates it once you confirm. Outside a Git
repository it creates nothing.

In a project the Setup view shows:

- **Coding agents:** for each agent agent-loop knows, whether its program was found and which parts of the workflow are
  missing. **Install** brings its skills, subagents and instructions (`setup install-assets`), **Block pushes** the rules
  that keep it from publishing by itself (`setup sync-policy`).
- **Settings:** every question of `setup wizard` with what it does, its value and where that comes from. Choose, or write
  the value in a sheet. What agent-loop recommends is a button and is never chosen for you. A changed setting is marked
  and can be undone; nothing is written until **Review and save**. The checks that agent-loop found in `composer.json` and
  `package.json` are listed without a choice, because it keeps none: what runs for every task is set in `contract.validation`.

Before each of these writes agent-loop makes a preview, and the sheet shows it: every setting with its value before and
after, or every file. Saving settings is bound to the digest of that preview, so agent-loop refuses when
`.agent-loop/init.json` or the result changed in the meantime. Agent Loop reads most settings from the committed file:
commit it with the Changes panel. The personal language is shown only, because it is not part of the project. The view
needs agent-loop 0.26.12 or later, whether it is the one of the project, the configured or the bundled one; with another version of
the settings it says which one it found.

### Trusting a project's own agent-loop

A project's `vendor/bin/agent-loop`, or the one below `tools/agent-loop/`, is code that came with the project: opening a cloned repository must not
execute it. Until you trust a project, the views use the installed bundle or `agent-loop` from `PATH` and show a notice naming the
vendored executable that was not run, with a **Trust this project** button. Trusting is per project root and
is remembered in `$XDG_STATE_HOME/agent-workspace/trusted-projects.json` (else under `~/.local/state`); from
then on the vendored executable is used. A configured `agent_loop_bin` always wins and needs no trust,
because setting it is itself the explicit choice. `--snapshot-json` and `--headless-mode` follow the same
rule and never prompt; the snapshot JSON names the unused vendored executable in `vendored_unused`.

A background thread runs them, so the window never waits for a subprocess. Data is read when a view is
opened, when the overview is opened, when you ask for a refresh, and every `loop_refresh_secs` seconds while
any view but the terminal, or the overview, is open in any window. While every window shows its terminal with the overview
closed, it is read every 30 seconds, because the bar shows where you are needed; the [list of
agents](#which-agent-needs-you) is read as often as before.

## Flags

| Flag | Meaning |
|---|---|
| `--project <path>` | The Agent Loop project for the views, and the shell's start directory unless `--dir` is given. In a directory without `.agent-loop` the Board offers to set it up. Default: the nearest directory with `.agent-loop` at or above the working directory, or at or above `--dir` when that flag is given. |
| `--snapshot-json <path>` | Read the project once, write the decoded snapshot as JSON to `<path>` (`-` for stdout) and exit. Exit 0 even when a source failed, because the failure is in the document. Exit 1 when there is no project or the file cannot be written. |
| `--headless-mode <m>` | View for `--demo --screenshot`: `terminal`, `settings`, `palette`, `splits`, `board`, `archive`, `workflow`, `evidence`, `learning`, `setup`, `code`, `edit`, `history`, `authors`, `page`, `search`, `everywhere`, `overview` or `changes`. The last fifteen read the project or its checkout once before drawing. |
| `--board <id>` | The board to show first in a project with several. Default: the one shown last when sessions persist, else the project's default board. |
| `--task <id>` | The task, card or Learning record selected in the view of `--headless-mode`. For `code`, `edit`, `history`, `authors`, `page` and `changes` (the file beside the panel) it is a file, such as `src/Foo.php:12`, for `search` and `everywhere` the text. |
| `--screenshot <path>` | Render one 2x PNG without a window and exit. |
| `--demo` | A static terminal showcase instead of a shell. |
| `--dir <path>` | Start the shell in this directory. Without `--project`, the views also look for a project at or above this directory. |
| `--cmd <command>` | Run a shell command instead of the login shell. |
| `--persist`, `--no-persist` | Turn [persistent sessions](#persistent-sessions) on or off for this run, whatever `persist_sessions` says. |
| `--config <path>` | Load and save the configuration at this path. |
| `--dark`, `--light` | Override the configured theme. |
| `--cols <n>`, `--rows <n>` | Size of the first terminal (default 100x30). |
| `--ws <url>`, `--auth-env <var>`, `--allow-insecure`, `--allow-private-ips` | Attach to a remote PTY over WebSocket (one pane, no views). Only `ws://`, see [Limits](#limits). |
| `-V`, `--version`, `-h`, `--help` | Print the version or the usage. |

## Keys

The table is the Linux and Windows default. On macOS the view, palette and settings shortcuts use `Cmd` in
place of `Ctrl`. New tab, split right and split down are `Cmd+T`, `Cmd+D` and `Cmd+Shift+D`.

| Keys | Action | Name in `[keys]` |
|---|---|---|
| `Ctrl+Shift+Y` | Show Terminal | `show_terminal` |
| `Ctrl+Shift+B` | Show Board | `show_board` |
| `Ctrl+Shift+G` | Show Workflow | `show_workflow` |
| `Ctrl+Shift+J` | Show Evidence | `show_evidence` |
| `Ctrl+Shift+M` | Show Learning | `show_learning` |
| `Ctrl+Shift+S` | Show Code, and in it Go to file | `show_code` |
| `Ctrl+Shift+R` | Refresh Agent Loop Data | `refresh_agent_loop` |
| `Ctrl+Shift+L` | Toggle Overview | `toggle_overview` |
| `Ctrl+Shift+I` | Go to Agent That Needs You | `next_agent` |
| `Ctrl+Shift+F8`, `Ctrl+Shift+F7` | Next Place in the Last Output, Previous Place | `next_place`, `previous_place` |
| `Ctrl+Shift+D` (macOS `Cmd+Shift+U`) | Toggle Changes | `toggle_changes` |
| `Ctrl+Shift+F12` | Focus Mode | `toggle_focus_mode` |
| none | Changes Side by Side | `toggle_split_changes` |
| no key by default | Commit, Push | `commit`, `push` |
| no key by default | Show Agent Loop Setup | `show_setup` |
| no key by default | New Card | `new_card` |
| `Shift`, `Shift` | Search everywhere | `search_everywhere` |
| `/`, `Ctrl+Shift+F` (in Board, Workflow, Learning or Code) | Search; in Code, `Enter` and `Shift+Enter` go to the next and previous match | `start_search` |
| `Alt+Left`, `Alt+Right` (in Code) | Back and forward | |
| `Up`, `Down`, `PageUp`, `PageDown`, `Home`, `End` (in Code) | Scroll | |
| `Esc` (in Board or Workflow) | Close the detail panel, then drop the filter, then go back to the terminal | |
| `Esc` (in Code) | Close the list below the code, then drop the search, then go back to the view it was opened from | |
| `Ctrl+Shift+P` | Command palette (has the View actions, including Toggle Overview) | `toggle_command_palette` |
| `Ctrl+Shift+T`, `Ctrl+Shift+O`, `Ctrl+Shift+E` | New tab, split right, split down | |
| `Ctrl+,` | Settings | |

**Focus Mode** hides the bar, and in the Code view everything around the text; the same key brings it back. Search, tabs and all
other shortcuts keep working. An agent that waits for you is still said, at the top right.

The Changes panel starts with the file the Code view shows. Long evidence of a Learning record starts folded and says how many lines
it has.

Controls appear where they mean something: the search fields of the Code view while you search, the filter of a list once it has
more than a few entries or states to choose from (`/` opens it at any time). Data is read again by itself; a click on **fetched …** at
the bottom does it now.

While another view than the terminal is shown, nothing you type or click reaches the terminal behind it.
Shortcuts that act on a pane (copy, paste, close pane, focus, resize, clear) do nothing there, except that
Paste works in a text field;
shortcuts that act on tabs and splits switch back to the terminal first; window and app shortcuts work as
usual. The palette lists every action with its current shortcut.

## Configuration

`$XDG_CONFIG_HOME/agent-workspace/config.toml`, or `~/.config/agent-workspace/config.toml`, or the path
given with `--config`. The file is reloaded when it changes. The keys added for the views:

| Key | Default | Meaning |
|---|---|---|
| `agent_loop_bin` | `""` | Path of the `agent-loop` executable. Empty means: the project's `vendor/bin/agent-loop` once the project is trusted, else the installed bundle or `agent-loop` from `PATH`. See [Trusting a project's own agent-loop](#trusting-a-projects-own-agent-loop). |
| `agent` | `""` | Command of the coding agent that **Start agent** runs, for example `claude --model opus`. The prompt is added as one argument. Empty means: a known one on `PATH`, and you choose when there are several. |
| `commit_message` | `""` | Command for **Suggest** in the commit sheet. It runs in the checkout, reads the request on its standard input and prints the message, for example `llm -m my-model`. Empty means: Claude Code or Codex. |
| `language_servers` | `[]` | Language servers that start with the first file of their kind, as endings and command: `["go: gopls", "py pyi: pylsp"]`. They come before the known ones, which start on a click. |
| `editor` | `""` | Command that opens a file from the Code view, for example `code` or `phpstorm`. Empty means `$VISUAL`, `$EDITOR`, then `vi`. A terminal editor opens in a tab. |
| `changes_split` | `false` | The Changes panel shows old and new lines side by side. The button **◫** in the panel changes it. |
| `key_preset` | `"phpstorm"` | The editor whose shortcuts the views have: `phpstorm`, `vscode`, `eclipse`, `netbeans` or `sublime`. |
| `loop_refresh_secs` | `5` | Seconds between refreshes while a view or the overview is open (without one, every 30 seconds for the numbers in the bar), and between reads of the list of agents. `0` turns the periodic refresh off (opening a view or the overview, and Refresh, still read). At most 3600. |
| `persist_sessions` | `false` | Keep sessions running when the app closes and restore the layout at the next start. Needs tmux. Read at start only. See [Persistent sessions](#persistent-sessions). |

Shortcuts are set in a `[keys]` table, for example `"ctrl+shift+b" = "show_board"`. All other keys (theme,
fonts, padding, opacity, scrollback, shell integration, clipboard, bell, quick terminal) are bterm's and can
be changed in Settings. A program in a pane may put a text on your clipboard only while you use that pane, and
the app asks first (`clipboard_write = "ask"`; also `"allow"` and `"deny"`). What you copy yourself is never asked about.

## Persistent sessions

Off by default. With `persist_sessions = true` in the config, or `--persist` on the command line, closing
the app does not end what runs in its panes, and the next start in the same project brings back the same
windows, tabs and splits with every pane attached to its work again. A window that was showing Board or
Workflow opens on that view again and reads the project, still without changing it. It needs `tmux` 3.0 or
newer on `PATH` (tested with 3.0a, 3.1c and 3.4). If tmux is missing the app starts as usual, without
persistence, and says so in a toast.

### How it works

Every pane runs a tmux client attached to a session of its own on a private tmux server:

    tmux -L agent-workspace -f /dev/null ... new-session -A -s aw-<project>-<n> -c <directory>

That line is run by `/bin/sh`, whatever your shell is; the program in the session is your `$SHELL`. The app
is only a client. The programs belong to the tmux server, which keeps running when the app is
gone. Your own tmux (the default server) is not touched and is not needed.

The layout is written to one JSON file per project root, or per start directory when there is no project:

    $XDG_STATE_HOME/agent-workspace/project-<hash>.json      (or dir-<hash>.json)
    ~/.local/state/agent-workspace/...                        when XDG_STATE_HOME is not set

It holds, per window, the size, the selected view, the tabs and which one is selected, each tab's split tree
with directions and ratios, and per pane the session id and its last known directory. It is written one
second after the layout last changed and at exit, through a temporary file and a rename. Session ids are
stored in it; they are never derived from anything that changes between runs. A layout has at most 16
windows; New Window stops there and says so.

At start, each pane attaches to its session. A session that is gone (the machine was restarted, or it was
killed) is started again under the same id in its last directory, and a toast says how many panes that
happened to. A state file that is not valid JSON, has another `format_version`, belongs to another project
or tmux socket, or describes a layout that cannot be rebuilt completely is not used at all: the app starts
fresh, says why in a toast, and keeps the file as `<name>.rejected`. Sessions that file referred to are
left running; see "Leftover sessions". When tmux does not answer within two seconds at start, the file is
left alone and this run is not persistent. The first window still fails when `--dir` is not a directory.

### What closing does

| You do | Sessions |
|---|---|
| Quit, or close the last window | Keep running. The app detaches and asks nothing, because nothing ends. |
| Close a pane or a tab | End, after the usual confirmation. You closed it. |
| Close one window while another is open | End, after the usual confirmation. Nothing would attach to them again. |
| `exit` in the shell | The session ends by itself and the pane closes, as without persistence. |
| The app is killed or crashes | Keep running. The layout is the one last written. |

Quitting always means "detach", so there is no separate "detach and quit" command. To quit and end
everything, close the tabs first, or end the server afterwards (below).

### What survives and what does not

Survives: the running programs, their screen and tmux's scrollback (50,000 lines per pane), each pane's
directory, the windows' sizes in cells, tabs, tab names set by the app, splits with their ratios, the
focused pane and selected tab, which view each window showed, and which pane is attached to
which background agent or was opened for which task. A restored view reads the
project again through the same owner commands. An answer that was not sent is not kept.

Does not survive: a restart of the machine (tmux sessions live in memory; the layout comes back and the
panes start fresh shells in their last directories), the window positions, a zoomed pane, the app's own
scrollback and search position, and anything in the drop-down quick terminal, which is a plain shell.

### What is different inside a pane

- tmux is configured by the app, not by `~/.tmux.conf`: no status bar, no prefix key, mouse on, no escape
  delay, titles passed on. This was chosen so that a pane behaves the same on every machine and so that a
  status bar, a prefix key or plugins from a personal configuration cannot end up inside every pane. The
  price is that your tmux key bindings and options do not apply here. Options can still be changed on the
  running server, for example `tmux -L agent-workspace set -g mouse off`; the app sets its own again when
  the next pane attaches.
- There is no tmux prefix key, so `Ctrl+B` reaches the program and tmux's own windows, splits and detach
  keys do not exist. Use the app's tabs and splits.
- The mouse wheel scrolls tmux's history (tmux copy mode; `q` or `Esc` leaves it). A drag selects in tmux
  and copies into tmux's paste buffer; tmux also offers the text to the system clipboard. The app
  asks each time before it takes it, unless Settings or `clipboard_write = "allow"` say otherwise. Hold
  `Shift` while dragging for the app's own selection, which asks nothing. tmux draws on the alternate
  screen, so the app's own scrollback and search only see what is on screen; lines that scrolled away are
  in tmux's history.
- Focus reporting is on, and a notification that a program wraps for tmux (as Codex and Gemini CLI do) reaches the
  app. One that is not wrapped stays in tmux; the bell always arrives. tmux before 3.3 has no switch for this and passes it on.
- `TERM` inside is tmux's default (`tmux-256color` with tmux 3.4), with true colour passed through.
- The app's shell integration is not loaded, so prompt marks (jump to previous or next prompt) and
  directory tracking by the shell are not available. New tabs and splits still start in the focused pane's
  directory, which the app asks tmux for.
- A tab is titled by the title its program sets, else by the program's name (`bash`, `vim`).
- `--cmd` runs, `--demo`, `--screenshot` and `--ws` are never persistent.
- One persistent app per project (or start directory) at a time. A second launch exits with an error
  before attaching to sessions or writing the layout. Use `--no-persist` for a separate, temporary window.
  The state directory contains a sibling `.lock` file; the OS releases its lock when the app exits,
  even after a crash. Do not remove the sentinel while the app is running.
- Linux and macOS only; tested on Linux.

### Leftover sessions

Sessions can outlive their layout: after a rejected state file, after `tmux detach-client` from outside,
or when the state file was deleted. New panes never attach to such a session by accident. To see and end
them:

    tmux -L agent-workspace ls                              # all sessions of all projects
    tmux -L agent-workspace attach -t aw-1a2b3c4d-3         # look at one in another terminal
    tmux -L agent-workspace kill-session -t aw-1a2b3c4d-3   # end one
    tmux -L agent-workspace kill-server                     # end everything

`AGENT_WORKSPACE_TMUX_SOCKET=<name>` (lower-case letters, digits and hyphens) makes the app use another
server than `agent-workspace`; the tests use it to stay away from real sessions.

## Files

| File | Role |
|---|---|
| `loop_model.blood` | The data the views show: snapshot, sources, failures |
| `loop_decode.blood` | Strict decoding of the three JSON documents (schema version and shape) |
| `loop_fetch.blood` | Project discovery, the three read commands, the snapshot JSON |
| `loop_task.blood` | One task: its three reads, the diff, and the fixed commands for answers |
| `loop_evidence.blood` | Drawing of the Evidence view and the answer sheet |
| `loop_explain.blood` | What the agent explains about a change: decoding, order, its page beside the decision |
| `loop_history.blood` | The history of a task: decoding, where the shapes of the graph stand, drawing |
| `loop_learning.blood` | The Learning view: decoding, reading in the background, the commands of its sheets, drawing |
| `setup.blood` | The Setup view: decoding, the changes that are not saved, previews, the commands that write |
| `setup_view.blood` | Drawing of the Setup view, and the views without a project |
| `loop_trust.blood` | Which project roots may run their own `vendor/bin/agent-loop` |
| `loop_view.blood` | Drawing of the Board and Workflow views |
| `loop_filter.blood` | Search and quick filters of the Board and Workflow views |
| `loop_boards.blood` | The configured boards and the switcher in the header of the Board view |
| `board_sync.blood` | The board in line with the workflow: the plan of agent-loop, its sheet, the way to a conflict |
| `loop_archive.blood` | The archive of the shown board: its list, archiving and restoring |
| `agents.blood` | The agents of Claude Code: decoding their list, finding their panes, the hint in the bar, going to one |
| `icons.blood` | The signs at the buttons: one table from the word to its sign, and how a sign is drawn without a font |
| `badges.blood` | The numbers at the views in the bar |
| `notices.blood` | Bells and notifications of programs in panes, and the tab a task was started in |
| `loop_overview.blood` | The left overview: sections from the owner JSON, drawing, dock versus overlay |
| `loop_app.blood` | The background refresh thread, view switching, input routing, `--snapshot-json` |
| `code.blood` | The Code view: reading a file and the list of files, decoding the links, finding file names in texts |
| `code_view.blood` | Drawing of the Code view, and the links in the other views |
| `brackets.blood` | The bracket that belongs to the one beside the caret |
| `key_presets.blood` | The shortcuts of other editors: one table, and which key wins where |
| `code_tree.blood` | The left column of the view, its lists, and moving in the view with the keyboard |
| `page.blood` | A Markdown text as a page: reading it with `pkg/md`, its diagrams with `pkg/mermaid`, words into lines, where links lead |
| `page_view.blood` | The page in the Code view: when it is shown, scrolling, drawing |
| `strip.blood` | The strip at the right of a file and of a diff: what is where, going there |
| `line_changes.blood` | Which lines of the shown file are not committed yet |
| `line_authors.blood` | Who changed each line: asking Git, the column beside the line numbers, the way into the history |
| `file_history.blood` | The history of a file: asking Git, the list of commits, the lines of the chosen one |
| `code_search.blood` | The search in all files: asking Git, its list, drawing |
| `everywhere.blood` | Search everywhere: the two presses of Shift, asking for names, the list, going there |
| `lang_server.blood` | The talk with a language server: which one, what is asked, what its answers mean |
| `lang_app.blood` | Running language servers: starting, giving them the shown text, what a click on a name does |
| `term_links.blood` | Which word of a terminal is a file, the line it names, and the click on it |
| `code_app.blood` | The view's reads in the background, going to a place, its keys |
| `watching.blood` | Noticing changes on disk with Blood's `watch`, so that a shown checkout is read when something happened |
| `changes.blood` | Reading a checkout with Git, parsing its patch, syntax colours |
| `unsaved.blood` | Copies of unsaved text in the state directory, and taking them back after a crash |
| `changes_view.blood` | Drawing of the Changes panel |
| `turns.blood` | What an agent changed since it was last sent off: remembering the files of a checkout and comparing with them |
| `ribbons.blood` | Old and new lines side by side: the lines of each side, how both scroll together, the bands between them |
| `moved_code.blood` | Finding blocks that only moved, their label and the way to the other place |
| `line_notes.blood` | Notes and problems on lines: decoding, reading and checking in the background, their rows, list and sheets |
| `commit.blood` | Committing and pushing: what is chosen, the check against what was shown, the Git commands, their sheets |
| `suggest.blood` | The suggested message of a commit: what is sent, the one call of the agent, its answer in the field |
| `changes_app.blood` | The panel's reads in the background, its clicks and keys, opening the editor |
| `persist.blood` | Persistent sessions: the state file format and its checks, the tmux command lines and calls |
| `persist_app.blood` | Persistent sessions in the app: what closing does, saving the layout, restoring it |
| everything else | bterm: `main.blood` (app host), `chrome.blood` (bar, palette, settings), `keymap.blood`, `config*.blood`, `layout.blood`, `transport.blood`, `worker.blood`, `args.blood`, `themes.blood`, `notif.blood`, `redact.blood` |

## Limits

- Only the cards of the shown board are read. `workflow status` covers every configured board, so in the Workflow a task
  whose card is on another board has its id instead of a title. The app does not read `kanban.config.json`.
- There is no way to run a next action from the app; use the terminal for that.
- The accepted change is shown only when the Git repository here still has the accepted state.
- One project per app run, chosen at start. It does not follow the shell's working directory.
- Tested on Linux x86_64 only. The macOS and Windows code paths of bterm are still there but are not built
  or tested here.
- The view switch is left out of the bar when the window is too narrow for it (below about 442 pt) and in the
  drop-down quick terminal. The shortcuts and the palette still work.
- If the platform gives the app no second thread, the views say "Refresh is unavailable" instead of
  blocking the window; `--snapshot-json` still works there.
- Quitting ends an `agent-loop` command that is still running, together with its process group. An
  answer that is being recorded is not interrupted: the app waits for it.
- `--ws` sessions and `--cmd` with `--screenshot` use bterm's single-pane runner and have no views.
- TLS is turned off (`tls.Disabled`): Blood calls its own TLS code unaudited. A `wss://` address is refused before anything is
  sent. Use an SSH tunnel and `--ws ws://127.0.0.1:<port>/… --allow-insecure --allow-private-ips`.
- Supported owner output: board summary and card list with `schemaVersion` 1, workflow status and
  workflow history and pipeline status with `schema_version` "1.0" and workflow report with `schema_version` "2.0", and file links with `schema_version` "1.0". Anything else is shown as an unsupported-schema error.

## The bundle (Linux x86_64)

`bin/stage-bundle build/agent-workspace /tmp/agent-workspace` makes a directory you can start the app from on a machine
without PHP and Composer:

| Path | What it is |
| --- | --- |
| `agent-workspace` | the app |
| `agent-workspace-runtime/` | the [standalone archive](https://github.com/voku/agent-loop/blob/main/docs/standalone.md) of agent-loop as it was released: launcher, `agent-loop.phar`, its own PHP and its notices |
| `licenses/` | the licences of the app |

It still needs the system libraries of the app, and `libwgpu_native.so`, which `bin/blood-setup --system-deps` installs.

The release and its checksum are pinned in `blood-pins.env`, and another archive is refused. The app runs the launcher by
its absolute path, unless `agent_loop_bin` or the project's own trusted `vendor/bin/agent-loop` comes first. The bundled PHP
is used for nothing else: it is not on the PATH of the shell in the app.

PHPStan, slop checks, tests and the like are not in the bundle. They have to run in the version and with the configuration
of the project, and Agent Loop runs them through the commands the project names (`make`, Composer scripts, a shell script).
One thing depends on it: names of methods and properties in the Code view are links only when the project has PHPStan in its
`vendor/`, because agent-map builds that part of the map with it. Names of classes work without.

CI stages the bundle and uses it in a project with no PHP, Composer or Agent Loop on PATH and no network: it compares the
Board and the Workflow with the bundled owner's own answers, lets the bundled owner follow a name between two files, renders
the views, and checks that no program of the project was run. No binary is uploaded.
