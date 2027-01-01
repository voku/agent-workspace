# Experiment K: can a machine discover a better rename rule?

Measured on 2027-01-01 with the programs and answers of the experiments G and I (agent-map 0.26.31, PHP 8.3.6). Nothing here is built, run by CI or used by a package. No rules were written before the run, so this is a small exploration and no passed or failed condition.

**Result: the search finds a good rule in seconds, but none without mistakes, and there is little left to win.** The idea was that a program searches for a rule that says which method renames are safe, and PHP judges every answer. Trained on all programs with 4 types, the rule accepts 97.9 % of the safe renames in programs with 5 types that it never saw, and 54 that break. Stricter settings and more examples bring the mistakes down to a few, never to zero. The rule GT, made by hand in Experiment I, has none on the same programs.

**Decision:** not built.

## The search (`synth.py`)

- Input: 103,921 different renames in the programs with 4 types and 36,651 in random programs with 5 types, each with the answer of PHP.
- 1,958 facts such as "a renamed method is in a type that uses a trait with the method". The building blocks (kinds of types and declarations, relations between types) were chosen by hand, the facts are all combinations of them.
- A rule is a list of cases, and a case is a list of facts that all hold. The search is greedy: it takes the fact that separates best until no wrong rename is left in the programs it learns from.

| Rule | Learned from | Safe ones accepted, 5 types | Wrong, 5 types |
| --- | --- | ---: | ---: |
| today's planner | | 11,579 of 22,868 (50.6 %) | 366 |
| T, by hand | 1 to 3 types | 21,367 (93.4 %) | 750 |
| GT, by hand | 1 to 3 types | 20,997 (91.8 %) | **0** |
| machine, 5 cases | 1 % of the programs with 4 types | 22,397 (97.9 %) | 323 |
| machine, 8 cases | 10 % | 22,217 (97.2 %) | 83 |
| machine, 11 cases ([rule.json](rule.json)) | all | 22,393 (97.9 %) | 54 |

- "Safe" is measured with the methods that today's planner wants to rename. GT may add methods to them. That way it also makes 10,466 of the 13,783 other renames work, which the machine can only refuse. This step was found by hand on the programs with 1 to 3 types. The search had no way to find it.
- GT was fixed before the programs with 4 and 5 types were judged (`../expI/CONDITIONS.md`).
- Of the 54 wrong ones, PHP refuses the program in 13 and runs other code in 41 (`log/wrong.txt`). Today's planner accepts 24 of the 54 too.
- In the programs with 4 types there are 111 situations in which the facts are the same for a safe and an unsafe rename. They hold 1,025 safe renames that no rule made of these facts can accept without a mistake.

## More rounds with counterexamples (`rounds.py`)

The machine learns, decides fresh programs, gets all of them with their answers, so also every mistake, and learns again. 40 % of the programs with 5 types were never used for learning: 14,628 renames, 5,486 of them unsafe. "Smallest case" is how many renames a case has to win to be kept. A higher number gives a simpler and more careful rule.

| Smallest case | Wrong after 0, 1, 2, 3 rounds | Safe ones accepted after 3 rounds |
| ---: | --- | ---: |
| 3 | 26, 15, 11, 23 | 97.6 % |
| 30 | 26, 15, 11, 9 | 95.7 % |
| 300 | 3, 4, 2, 8 | 95.0 % |
| 1,000 | 3, 2, 2, 2 | 87.2 % |
| 3,000 | 3, 2, 2, 2 | 84.3 % |

## Why not to go on

- **Little to win.** In the 15 real projects of Experiment I, 12,228 renames were planned. The conditions made by hand there win 113 that are refused today. Beyond these, 270 (2.2 %) are refused without a proven reason, in 199 cases because of a callable or a text with the name, which the facts here do not describe. Another 304 need a person, because a call with an unknown name could reach the method.
- **Generated programs are not real code.** In Experiment I two versions without a mistake in 12,000 and 8,700 generated programs crashed doctrine-orm or changed its test results. A search learns only what its programs contain.

## What this does not show

- That no search can do it. This one is simple and greedy. A solver, other facts or a search that may also add methods were not tried.
- Anything about real code. The machine's rule was not run on a real project.
- The programs have one method name, no callers, no aliases and no `insteadof`.

## Where the idea came from

The question was whether the results in `openai/math` (a2bbc6fd) can be used here. All titles and the summaries of the closest results were read, not the papers. Most are pure mathematics, and the ones from computer science are about the growth of the running time on very large inputs. None is about a cost that was measured in these projects. Experiment J has the numbers for the SAT algorithm (`../../workflow-comparison/README.md`).

## Files

- `examples.php`, `synth.py`, `rounds.py`, `wrong.py`: the scripts. `log/`: what they printed. `rule.json`: the rule of the last row of the first table.
- After the first run the scripts got a folder as argument instead of a fixed path, the line about GT, and the setting for the smallest case. They were then run again, and the numbers that both runs have are the same.
- There is no raw data here, it is in the experiments G and I. Everything can be made again in a few minutes, with PHP 8.3 and Python 3 with numpy 2:

```
mkdir /tmp/k
tar -xJf ../expG/raw/programs.tar.xz -C /tmp/k
tar -xJf ../expI/raw/small.tar.xz -C /tmp/k
php examples.php /tmp/k
python3 synth.py /tmp/k
python3 rounds.py /tmp/k 3
python3 wrong.py /tmp/k
```
