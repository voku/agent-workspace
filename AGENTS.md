# agent-workspace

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
