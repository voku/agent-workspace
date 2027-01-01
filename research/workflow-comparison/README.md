# Experiment J: can a solver show which decisions of the workflow a change alters?

Measured on 2027-01-01 with `voku/agent-loop` at feadb8a6 and PHP 8.3.6 on 4 cores. Nothing here is built, run by CI or used by a package. The scripts are kept as they ran, with their absolute paths. No rules were written before the run, so this is an exploration and no passed or failed condition.

**Result: compare on random inputs before bringing in a solver. That finds regressions cheaply, and it does not prove that two versions are equal.** Running both versions on random inputs showed 332 of 341 faulty versions, most of them within seconds. Four real differences stayed hidden from it and showed only on inputs of the tests, so "no difference found" is not "no difference". No solver was run, so nothing here says how well one would do.

Of the last 40 changes of the central class only one was meant to change nothing, so the question comes up rarely here. The most useful outcome is another one: conditions that no test covered, one of them the approval check.

**Decision:** no solver and no new infrastructure now. A proof is worth its cost when equality itself has to be shown, or when a concrete problem comes up that random comparison and the tests cannot settle.

*Corrected on 2027-01-01: the first version said "no solver is needed", which the measurements do not show. The numbers are unchanged.*

## The algorithm from `openai/math` does not help

The theorem is in that repository (`SqrtLogSpace/Final.lean`, a2bbc6fd) and counts the solutions of a k-CNF formula in subexponential time. It was read here, not compiled.

- Its bound is `C · (bits+1)^d · 2^(A · n · (ln ln n)² / √ln n)`, with n+16 for n inside the logarithms. The proof has C > 28,700 and A of at least 257. Even with A = 1, the exponent stays above n from about n = 50 up to about n = 10^2390, and below 50 the constant is larger than what is saved.
- Up to a number `cutoff`, which the theorem only says exists, the machine tries every assignment.

This is about the proven bound. Nobody has measured the algorithm.

## How large the decisions are (`atoms.php`, `reach.php`, `history.php`)

- 2,671 methods have 13,766 conditions. 98.6 % of the methods have at most 25.
- 10 % of the conditions are in methods that call no other code of the project, 29 % in methods whose calls touch no file, process or clock. The rest asks files and Git, which a solver would have to model first.
- In the last 400 commits 1,577 methods with conditions changed. 60 of them (4 %) call no other code.

## Faulty versions of `RunPolicyEvaluator` (`mutate.php`, `diff.php`, `diff2.php`, `recorded.php`)

The class decides the state and the next step of a Run from values alone. 341 faulty versions: each condition negated, each `&&` and `||` swapped.

| How | Faulty versions that show a difference |
| --- | ---: |
| Random inputs, values read from the source | 332 |
| Any input that the whole suite of 5,561 tests gives the class (8,028 inputs) | 310 |
| One of both | 336 |

- 30,000 random inputs already show 288, in 15 seconds for all versions. The others needed better inputs: whole sections changed together, and texts such as `recovered execution pipeline:` that had been missing.
- Four versions were found only by the inputs of the tests. They need about seven matching values. Chance is bad at this. A solver works from the conditions themselves and might reach them; that was not tried.
- Of the last five, four need a malformed command and one gives the same answers.
- 310 is the most that the tests can notice. Whether they check the value is another question: of 185 versions that were run against the 17 fast test files, 49 survived, and for 28 of them the suite has an input that differs.
- Two identical versions showed no difference in 200,000 inputs. This only shows that the comparison raises no false alarm.

### Conditions without a test

`log/unseen.txt` lists 31 versions that no test can notice, 26 of them with a counterexample. Most swap the parts of a guard. The one that matters: `mutationAllowed()` needs an approved Contract **and** a current approval. If it took one of both, a Run with an invalid approval would be told to implement, and all tests would pass.

A test for it was added the same day in agent-loop #2251: `RunPolicyEvaluatorTest` now notices all 19 faulty versions of `mutationAllowed()`. The numbers above are from before it.

## Real changes (`commits.php`)

Of the last 40 commits on the class, 37 change an answer, as intended. One is called a refactoring, and the comparison found no difference in it. So "old equals new" is rarely the question. Two things in the repository already show a wanted change: `ContractDecisionTableTest` and `RunPolicyNextActionCensusTest`, which varies one value at a time.

## Names written with escapes (`escapes.php`)

`rename-plan` of agent-map 0.26.33 does not warn about `$mock->method("s\x61ve")`. Of 2,685,366 strings in 31,521 PHP files (the packages of this workspace with their dependencies, monolog, doctrine-orm, carbon) none writes a name like that. Not worth a change.
