# Experiment G: fingerprints that decide which rename checks may be left out

**Result: failed.** No selection of observations and no way to use one met the rules. [RULES.md](RULES.md) was written before the first result (`RULES.time`, SHA-256 `befb4ea43bf4630fe0d744ce457c9a7ea36b351345d886f59df080da88627f7e`) and was not changed. Nothing of this belongs into production.

Measured with agent-map 0.26.31 (d169779) and PHP 8.3.6 on 4 cores.

## What was checked

A program is a set of interfaces, traits and classes with one method name `m`. For every declaration of `m` the real planner makes a plan, and PHP loads and runs the program before and after it.

| | Programs | Renames | Planner says safe | Safe, but breaks the program |
| --- | ---: | ---: | ---: | ---: |
| all with 1 to 4 types | 48,550 | 135,321 | 21,012 | 0 |
| random ones with 5 types | 16,426 | 51,096 | 17,419 | 0 |

To see what a cheaper check would miss, the same was done with 18 faulty planners: the one before agent-map #297, which had two real bugs, and 17 different ones that a script made by changing one condition, or by leaving relations out of the map. With 4 types they break 80,078 renames.

## Results with 4 types

"Carry over" leaves a rename out when its class was seen, without a broken rename, in programs of up to 3 types. "One per class" checks the first rename of each class.

| Selection | Use | Work saved | Broken renames missed | In faulty planners |
| --- | --- | ---: | ---: | ---: |
| all 63 observations of the text, or 51 chosen from them | carry over | 1.4 % | 0 | 0 of 18 |
| 6 to 9 observations that separate the known bugs | carry over | 90 to 96 % | 1,508 to 1,974 | 14 to 18 of 18 |
| structural classes of Experiment E | carry over | 38.5 % | 302 | 7 of 18 |
| 51 observations of the text | one per class | 87 % | 6,683 | 18 of 18 |

- "Work saved" is calculated from the average time of a map and a plan. The cost of the observations is not taken off.
- One per class finds 15 or 16 of the 18 faulty planners. Random programs of the same cost find 16 on average (`log/why.txt`).
- The three-type test of agent-map finds 11 of 18. Of the other seven, its hand-written tests find six (`log/kill.txt`). The seventh is covered by agent-map #305.
- With 5 types the picture is the same, and no planner is faulty only there (`log/eval2.txt`).

## The empty class in between (agent-map #301)

An empty class between a parent and its child changed neither the status nor the renamed methods in 90,380 renames (`log/trcmp.txt`). But this relation does not find faults: the planner with the two real bugs gives the same wrong answers with and without the class (`log/oldcmp.txt`), and of the 17 made faults only two show up, and only in programs with 4 types (`log/meta.txt`). The two versions listed there under "no broken plan" are endless loops, not findings. #301 was closed for this reason.

## Timings

- `log/maps.log`: the whole check of all 48,550 programs, 4 processes, 356 seconds. The first and last line are the time in seconds.
- `raw/planner.tar.xz` has the seconds per part for the map, the plans, PHP and the whole.

## What this does not show

- The programs have no callers, no `insteadof` or `as`, no magic methods and only one method name.
- A finite set of programs is no proof for others.
- The 8,778 random renames that RULES.md names for the second validation were not used. Nothing had passed the first one.
- The judge runs calls only on classes that can be created. It says nothing about an abstract class without a concrete child.
- `profile.php` measures a plan with 1,000 programs in one folder. That says little about a real repository.

## Files

- `raw/*.tar.xz`: the programs, the verdicts of PHP, the answers of every planner version and of the real one. `raw/SHA256SUMS` covers them. The maps are left out (400 MB), `maps.php` builds them again.
- To check: unpack `raw/`, put `small-*.ser` and the files of `before297/` into `../expE/plan`, then run `collect.php`, `table.php` and `eval.php` with `selections.json`. The table of `log/eval1.txt` came out the same from these files alone.
- `log/`: the output of each step. `eval1.txt` and `eval2.txt` are the tables.
- Order: `../expE/plan/small.php` (programs), `maps.php`, `versions.php`, `collect.php`, `oracle.php`, `table.php`, `check.php`, `eval.php`, `why.php`. Then `sample5.php` and `hold2.php` for 5 types, `transparent.php`, `trpick.php`, `trcmp.php`, `oldcmp.php` and `meta.php` for the empty class. The `.txt` files beside them are the arguments of each run, for `xargs -P4 -L1 php`.
- The scripts expect agent-map in `/home/user/agent-workspace/packages/agent-map`, and `maps-old.php` its commit before #297 in `f/old`.
