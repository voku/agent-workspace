# Experiment M: do changes of parallel agents break each other without anyone noticing?

Measured on 2027-01-02 in the repositories of Agent Loop, most of it in agent-loop. Nothing here is built, run by CI or used by a package. The scripts are kept as they ran, with their absolute paths. The rules (`RULES.md`) were written before anything was measured.

**Result: hardly ever in this history, and no new tool is justified by it.** Two accidents in 1,014 merges, both repaired on their branch, and no case in which two correct changes broke each other unnoticed. Two things came up on the way that cost more: agent-loop can close a task whose test fails by then, and most merges into `main` bring no file that was not on the branch already, yet CI runs again.

*Interference* means here: two changes merge without a conflict, a test passes on both sides and fails on the merge.

| | Question | Rule | Result |
| --- | --- | --- | --- |
| M1 | Did CI miss interference? | count it | none in 422 fixes |
| M2 | Is a warning by changed names useful? | at most 10 % warnings on harmless merges | **fails**: 69 % where both sides change `src`, 18 % of all |
| M3 | Can test results be kept after a merge? | at least 30 % of the test time saved, nothing missed | 56 % saved, but not shown to miss nothing |
| M4 | What do the checks see in small programs? | no rule | 4 of 7 pairs |
| M5 | Did merges lose changes? | count them, agent-loop#1497 has to be found | 2 accidents found in 1,014, that one included |

## M1: did CI miss something? (`run/m1.py`, `run/m1_sum.py`, `log/m1.txt`, `log/m1-sum.txt`)

For every fix in agent-loop since 2026-12-01 its new tests were run on older revisions, to find the first one that fails while all its parents pass.

| | |
| --- | ---: |
| fixes looked at | 422 |
| with new test methods | 317 |
| where a new test passes with the fix and fails right before it | 297 |
| where an older revision passes, so that the cause could be found | 18 |
| of these, caused by an ordinary commit with one parent | 17 |
| caused by two sides that do not fit together | 0 |

In the other 279 the tests pass at none of the older revisions that were looked at. Usually what they test is new or was wrong from the start, but a revision that could not be run counts the same way, and the two were not told apart.

The 18th cause, `14c64f6d`, is marked `INTERFERENCE` in the log, and is none by the rule: that merge had conflicts, and its author put a further fix into the same commit. The fix had gaps, closed 8 minutes later.

## M2: warnings by file or name (`run/m25.py`, `run/names.php`, `log/m25.txt`)

693 merges without a conflict. In 181 of them both sides changed declarations in `src`.

| A warning when both sides ... | Merges | Of the 181 | Of all 693 |
| --- | ---: | ---: | ---: |
| change the same file | 60 | 33 % | 9 % |
| change the same method, constant or property | 35 | 19 % | 5 % |
| change something, and one side names it | 121 | 67 % | 17 % |
| any of the last two, or methods of the same name in different classes | 124 | 69 % | 18 % |

The rule asks about merges in which both sides change `src`, so the middle column counts: every kind of warning is above 10 % there. None of these merges is known to be broken. So the warning would have been wrong each time, and there was no case of M1 it could have found. The first two kinds would also see none of the seven pairs in M4, because there the two sides change different files.

## M3: keeping test results (`run/trace.py`, `run/times.py`, `run/m3.py`, `run/m3b.py`, `log/m3-real-times.txt`, `log/m3b.txt`)

Every fourth test file of agent-loop 0.29.13 was run under `strace`, to record which files of the project it opens. After a merge, a result of one side stays valid when the test read nothing that the other side changed. A changed `composer.lock`, `composer.json` or `phpunit.xml` counts as read by every test.

- 113 test files. One opens 38 files of the project (median) and 1,023 at most.
- Over the 367 merges of agent-loop without a conflict since 2026-12-01, 44 % of the test time has to run again when the results of both sides are kept, and about two thirds when only those of one side are. So 56 % is saved. In 148 merges nothing has to run again, in 27 everything.
- The plain rule "same tree, same result" never applies to these merges, because both sides have work of their own.
- Cross-check: in all 120 pairs of a fix and a recorded test file whose result the fix changed, the recording names a file that the fix changed.
- In 101 of the 367 merges (28 %) one side changed only Markdown, documentation or records. But 18 of the 113 test files open such a file, so a rule by file type alone would not be safe either.

So the saving is large enough for the rule. The other half of the rule, that nothing is missed, is not shown: the cross-check found no miss, but what the recording cannot see is listed at the end. It is not worth building now either: the recording takes more than twice as long as the tests, it has to be made again after every change, and the wait for CI is mostly the wait for a runner (see below).

## M4: small programs (`run/m4.py`, `log/m4.txt`)

Each side is valid alone, all seven merge cleanly in Git, and all seven are broken together.

| Pair | PHPStan | Tests of both sides |
| --- | --- | --- |
| method renamed / new caller | reports | fail |
| method removed / first user | reports | fail |
| may now return null / new user | reports | pass |
| another default value / code that relies on the old one | silent | pass |
| looser guard / new transition | silent | fail |
| less of a cache cleared / new cached value | silent | pass |
| constant in another unit / new user | silent | pass |

Three pairs stay unseen. Their tests were written so that they do not cover the combination, so this says what can slip through and not how often it does. Two pairs of the proposal are not in the table: outdated evidence is the next but one section, and a changed dependency was not built. There is one real case of that: agent-loop-runner `7481e2ae` failed in CI because agent-loop 0.21.15 had changed a method that a test of the runner called.

## M5: changes that a merge lost (`run/m25.py`, `log/m25.txt`, `log/merges-read.txt`)

In 11 of 1,014 merges a method is missing that one parent has and the other side did not remove. Read one by one, 2 are accidents, both on a branch and repaired there:

- `019f5a29` ([agent-loop#1497](https://github.com/voku/agent-loop/issues/1497)), repaired after 52 seconds. Git reported a conflict in `CHANGELOG.md` only. It undid five other files without a word and removed their tests, so the tests that were left passed.
- `d93ea3b2`, repaired after 20 minutes. Here a conflict was resolved by hand with the file of the other side.

Since 2026-12-06 agent-loop's CI checks for lost files (`tools/verify-merge-scope.php`). The other 9 were decided on purpose, replaced by another version, or no loss.

## Outdated evidence in agent-loop (`run/outdated_evidence.sh`, `log/outdated-evidence.txt`)

This one is real and can be repeated with the published agent-loop 0.29.13:

1. A task passes its only validation command, and `finish` records that.
2. Another branch is merged in. It changes a file outside the scope of the task, and the command now fails.
3. `finish` still counts the recorded pass and closes the task as `complete`.

The recorded pass is bound to the files of the approved scope only. The documentation of agent-loop says so, and the maintainer had accepted a related limit for the reuse of `verify` results (environment variables and ignored files, [agent-loop#1445](https://github.com/voku/agent-loop/issues/1445)). A tracked file that another branch changed was not part of that decision. It was tried with the execution profile `manual` only. In the code, the check of the recorded pass does not depend on the profile, but other profiles have further checks that may notice the changed base.

## Time spent on testing the same again (`run/same_tree.py`, `run/ci_days.py`, `run/ci_wait.py`, `log/same-tree.txt`, `log/ci-days.txt`, `log/ci-wait.txt`)

- Since 2026-12-01, 445 of 674 merges into `main` of agent-loop (66 %) have exactly the files of the branch that was merged. CI runs on every pull request and again on every push to `main`. In all 8 of these merges that were looked at, it had passed on the branch before. Estimated from these 8 over four days, the second run is 22 % of all runner time.
- The CI run of a pull request takes 10.5 minutes (median of 100 runs), its longest job just under 3. The last job waits 7.5 minutes for a free runner.

## What this does not show

- M1 only finds what was noticed later and fixed with a test, since 2026-12-01 and in agent-loop only. Interference that nobody has noticed is not in it. Older revisions were looked at in steps, so a test that passed only between two of them is missed.
- All repositories belong to one person and are written mostly by agents.
- M2 counts a merge as harmless when nothing is known against it, and only looks at merges in which both sides change a declaration, not just any line, in `src`.
- M5 looks for missing methods. A method that is still there but lost the change of one side is not found.
- M3 is measured on every fourth test file. By the times under `strace` in place of the real ones the share to run again is 42 % (`log/m3.txt`), and it stays there when files that a test looked for and did not find count as read (`log/m3-strict.txt`).
- M3 records opened files and listed directories. A test that only asks whether a file exists, or depends on the time, the network or another process, is not seen. Dependencies count as unchanged as long as `composer.lock` is. Test time is not waiting time: the jobs run side by side, and most of the waiting is for a runner.
- The share of runner time is an estimate from a small sample.
