# Experiment L: would another way to merge help agents that work in parallel?

Measured on 2027-01-01 with every merge commit of two parents in the 12 repositories of Agent Loop (agent-loop, agent-map, agent-ui and the others, 2026-03 to 2027-01-01). Nothing here is built, run by CI or used by a package. The scripts are kept as they ran, with their absolute paths. The rules (`RULES.md`) were written before the approaches were compared, when only the number of plain Git conflicts and their files were known.

**Result: no approach passes, and the conflicts are not where the idea looks for them.** 243 of 321 conflicts are in `CHANGELOG.md` and nowhere else. Neither the order of Fugue nor `merge=union` solves these: both put entries into the section of a version that is released already, and report nothing.

The idea was to merge text by the order of Fugue ([arXiv 2305.00583](https://arxiv.org/abs/2305.00583)), which never mixes what two writers put at the same place.

## How often (`log/merges.txt`, `log/by-month.txt`)

- 2,721 merges. In 1,014 of them both sides had commits of their own.
- 693 of these merge without a conflict, 321 do not. In December 2026 it was 218 of 663, and 174 of the 218 were in the changelog only.

## The approaches (`run/compare.py`, `log/report.txt`)

The judge is the merge that was really committed. *Unnecessary*: the committed file is just both changes together, in any order. *Differs*: no conflict was reported, but the file is not the committed one, beyond the order of lines. For a changelog, an entry under another version counts too.

| Files that both sides changed | Approach | Unnecessary conflicts | Necessary conflicts | Differs |
| --- | --- | ---: | ---: | ---: |
| `CHANGELOG.md` (522) | Git | 147 | 137 | 38 |
| | `merge=union` | 0 | 0 | 131 |
| | Fugue order | 0 | 0 | 179 |
| PHP (316) | Git | 13 | 75 | 13 |
| | Fugue order | 0 | 0 | 88 |
| | Mergiraf 0.20.0 | 4 | 57 | 22 |
| other (258) | Git | 10 | 40 | 4 |
| | Fugue order | 0 | 0 | 44 |
| | Mergiraf 0.20.0 | 5 | 35 | 7 |

- To pass, an approach needs at least 30 % fewer unnecessary conflicts than Git and than "refuse when both sides changed the file", and no more files that differ than Git has. All fail the second part.
- Fugue order and union never report a conflict. So they also decide the cases in which a person had to.
- Mergiraf, which merges by syntax, comes closest: 9 unnecessary conflicts in place of 23 outside the changelog, but 12 more files that differ. These 12 were not read one by one, so some of them can be a change that a person added to the merge.

## What goes wrong in the changelog (`log/why-changelog.txt`, `log/misplaced.txt`)

- In 30 of the 38 merges that Git did without a conflict and that were committed differently, lines stood under another version. One side had released in the meantime, so the heading above the entry was a new one.
- In agent-loop, 20 entries in 8 versions stand in the section of a version that did not contain them.
- It happened once more while this was written: agent-map [#317](https://github.com/voku/agent-map/pull/317) merged 0.26.35 without a conflict, with its four entries under 0.26.35.

## Merges without a conflict that break something (`log/failed-checks.txt`, `log/failed-checks-logs.txt`)

The checks of GitHub are known for 587 of the 693. 30 merges failed one. Read one by one:

| Cause | Merges |
| --- | ---: |
| The check that a released section of the changelog stays as it was | 8 |
| The same fault is on a parent already | 11 |
| Network or a registry (download refused, rate limit) | 6 |
| A newer version of a dependency or tool | 3 |
| The own change of the branch, which had not been checked before | 1 |
| The start script of an older release, the same on both parents | 1 |

So no two changes were found that fit together as text and not as code. One failed test beside a changelog failure (agent-loop `0c4a3fab`, a warning in `LifecycleRunRevisionMatrixTest`) was not explained. "Found" is what the checks could see, and for 18 of the 30 the check had not run on a parent, so there the cause was taken from the log.

## What follows

The costly file is the changelog, and it needs no new way to merge: one small file per change, put together at the release, has no line that two branches share. That is a change of the workflow and was not tested here.

## What this does not show

- All repositories belong to one person and are written mostly by agents. Most of the merges (agent-loop) come from one of them.
- A conflict was counted per merge, not by the time it cost.
- The order of Fugue was applied to lines, and a change that both sides made counts once. The real algorithm works on single characters and would leave it there twice.
- The committed merge is the judge. It can be wrong too: in agent-loop `3d7d7566` a conflict in `composer.lock` was resolved into invalid JSON, which five later merges took along.
