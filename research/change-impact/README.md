# Which methods have to be looked at after a change?

Measured on 2026-12-30 with the newest 150 commits of `voku/agent-map` that change `src` (7bc755a, 2026-09-10, to 155064f, 2026-12-25; no merges), PHP 8.3.6 on 4 cores. Nothing here is built, run by CI or used by a package.

**Result: no way was found to look at fewer methods without missing something.** What saves a lot misses a lot, and what misses none of the counted outcomes saves 2 to 5 %. Nothing was implemented.

After a change, all methods that call a changed one, directly or through others, could behave differently. The question was whether the search can stop earlier. It came from a repository of Lean proofs (`constantterm/gln`) that cuts a large structure into pieces and checks each one alone.

| Approach | Methods to look at | Compared with A | Changed outcomes missed (of 83) | With planted faults (of 194) |
| --- | ---: | ---: | ---: | ---: |
| A: all callers, direct and indirect | 3,965 | | 0 | 2 |
| Direct callers only | 1,526 | -61.5 % | 30 | 139 |
| B: stop at a method whose signature did not change | 840 | -78.8 % | 57 | 194 |
| C: stop at a method that is proven to behave as before | 3,872 | -2.3 % | 0 | not run |
| D: follow the changed data, careful | 3,822 | -3.6 % | 0 | 3 |
| D: follow the changed data, optimistic | 2,932 | -26.1 % | 22 | 111 |

- A **changed outcome** is a method that the commit did not touch, but that gives another result for the same input in the same test. It is not always a bug, many of these changes were intended.
- Counted are the 83 outcomes that came along calls. **All approaches, A too, miss 6 more** in 3 commits: there the changed code wrote something else to a file, a database or another process, and the method read it from there. No call leads from one to the other. Another 10 methods outside A differ only because a test reads the source of agent-map itself, and 4 more are in A (`log/inspected.txt`: "hidden state", found by the review of this folder).
- The target for D was set before D was built, after the first numbers of the others were known: at least 30 % fewer methods than A, and no more missed outcomes. D fails it, and so does even its optimistic version, which misses 22.
- Each commit was judged with its own two call graphs, before and after, not with the graph of today.

## Why it does not work

- **C:** 4 of 522 changed methods were proven equivalent. Most changes are meant to change something, so there is little to prove.
- **D:** most methods pass on what they get, so changed data can reach nearly everything. But of 1,524 untouched callers that the tests ran, only 83 (5.4 %) gave another result. "Can the change get here?" is nearly always yes, "does it make a difference for the values that occur?" is nearly always no, and the code alone answers only the first question.
- **Distance says little:** 10 % of the direct callers that ran had another outcome, 3 to 6 % at the distances 2 to 4, none of 105 at 5 or more (`log/inspected.txt`).

## The levels of D (`log/data-flow.txt`, `log/faults.txt`)

| Level | Methods | Compared with A | Missed of 83 | Planted faults missed (of 194) |
| --- | ---: | ---: | ---: | ---: |
| strict, also follows shared state to other readers | 19,644 | +395 % | 0 | 2 |
| `rm`, callers only ("careful" above) | 3,822 | -3.6 % | 0 | 3 |
| `rmvw`, library calls do no harm | 3,750 | -5.4 % | 0 | 5 |
| `rmvwxfc`, ignores exceptions, state and branches ("optimistic") | 2,932 | -26.1 % | 22 | 111 |

The first run of D missed 7 of the 83, because it did not see new properties. The first planted faults showed a second gap. Both were closed, and D was run again on the same commits. So its 0 of 83 is not an independent test.

## Real regressions (`log/bisect.txt`, `log/regressions.txt`)

Of 57 fixes with a test that failed before, 8 had a test that passed at an earlier commit. One of the 8 was taken out by hand: the test names a cache version that was still right at that commit. In the seven that are left the fault was in a method that the breaking commit had changed or added, so every approach starts at the right place.

The wrong behaviour also showed in 8 methods that the breaking commits had not touched. A and C contain 7 of them, the direct callers 5, B one.

## Recorded results instead of proofs (`log/recorded.txt`)

If the search stops where all recorded inputs give the same result before and after, it saves about 48 %, but misses 14 % of the changed outcomes (6 to 20 % over 20 random halves: half of the test files decide, the other half judges). This may help to decide what to look at first. It is no safe place to stop.

## Gaps in the call graph (`log/runtime-calls.txt`)

At the newest commit, 32 of 2,015 calls that the tests really made were not in the graph of agent-map. 26 were constructors, mostly `new X()` in the default value of a parameter. Reads of class constants were missing too. None of the 83 was missed because of this, but A misses one of the planted faults where such a call is not in the graph (`mapDigest` to `computeMapDigest`). The constructors and the constants were fixed in agent-map 0.26.22.

## What this does not show

- This is one PHP repository. Seven regressions are too few to compare the approaches with them.
- The tests ran 1,891 of the 3,965 methods in A, so 83 is a lower bound. "0 missed" means none of those that the tests could see.
- 132 of the 150 commits change something in a method, constant, property or package that other code uses. 131 of them could be compared at run time, one run gave no readable result.
- Every revision ran with the newest versions of its dependencies that its `composer.json` allows, not with those of its time.
- The 93 planted faults are all in the newest revision. 47 of them change the outcome of a caller. For one of them (`ab/mut/92.json`) no test ran, so it says nothing.
- C and D were written for this and know only a part of PHP. What they do not know counts as changed. They give the expected answer in 27 and 24 small cases (`log/cases-*.txt`). C does not look at named arguments: it takes a method with a renamed parameter for equal, and one of the 27 cases expects that. The review found more such gaps in C, for example built-in functions that print something. They can only make C look better than it is.

## Files

- `work/`: the scripts as they ran, `ab/`: the preparation and the list of commits. `symbols.php` and `instrument.php` read and record the code, `equiv.php` is C, `flow.php` is D, `observe.py` compares the outcomes, `mutobs.py` plants the faults.
- `raw/graphs.tar.xz` and `raw/symbols.tar.xz`: the call graph and the declarations of all 235 revisions. `raw/results.tar.xz`: what C, D, the tests, the planted faults and the search for regressions gave for each commit. In the error messages the path of the machine is shortened to `S`.
- Left out: the checkouts of the revisions and the call sites with their positions (470 MB), which only `flow.php` needs. `ab/prep.py`, `ab/map1.sh` and `ab/site1.sh` make them again.
- `log/`: the tables. `inspected.txt`, `faults.txt`, `recorded.txt`, `data-flow.txt` and `cases-*.txt` were printed again on 2027-01-01. The first three and `data-flow.txt` come from a fresh folder with only these files and a clone of agent-map, and have the same numbers as on 2026-12-30.

The tables can be made again in about two minutes, with Python 3, Git, `xz` and 600 MB of disk space:

```
mkdir -p /tmp/impact/dl
cp -r work ab /tmp/impact
for f in raw/*.tar.xz; do tar -xJf $f -C /tmp/impact; done
git clone --bare https://github.com/voku/agent-map /tmp/impact/dl/voku-hist
cd /tmp/impact
python3 work/depth.py .
FLOW=rm python3 work/scored.py .
python3 work/mutscore.py .
python3 work/replay.py .
```
