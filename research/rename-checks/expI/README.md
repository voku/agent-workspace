# Experiment I: does agent-map refuse renames that are safe?

**Result: yes, but fewer than it looked like, and the condition that was tried does not pass.** The last version accepts 113 (8.8 %) of 1,277 refused renames in 15 real projects. The rules ask for 10 %. Of these, 41 were run against the tests of their project: no test fails, but two of them are PHPUnit tests called `test`, which PHPUnit does not find under the new name. The second half of the condition, which takes false warnings away, let a wrong rename through and fails.

Two other findings matter more. Some renames that are "safe" today break the tests, mostly because a mock names the method as a text. In monolog this is about one in 20: 24 of 30 tested ones among the 53 that rule M or D warns about, 0 of 30 among the other 851. And one plan takes up to a minute, because every file is parsed again and again.

[RULES.md](RULES.md) was written before the first rename was classified (`RULES.time`) and was not changed. Nothing in agent-map was changed.

Measured with agent-map 0.26.31 (d169779) and PHP 8.3.6 on 4 cores.

## What is refused, and what would happen

The judge is PHP: it runs the program before and after the rename and compares which method each call reaches. That PHP accepts the changed program is not enough.

Small programs with one method name, no callers (`log/small.txt`), judged with the methods that the planner itself wants to rename:

| Today's answer | Renames (4 types) | Behaviour stays | Old name still answers | Other code runs | PHP refuses |
| --- | ---: | ---: | ---: | ---: | ---: |
| accepted | 20,150 | 99.3 % | 0 | 0.7 % | 0 |
| refused: method of a trait | 50,617 | 93.6 % | 0 | 6.1 % | 0.3 % |
| refused: would uncover a trait method | 27,695 | 9.8 % | 66.8 % | 0.0 % | 23.4 % |
| refused: both | 33,982 | 3.8 % | 54.2 % | 29.2 % | 12.9 % |

The 0.7 % that are accepted today are abstract classes with two contracts and no concrete child. Whether that is wrong can be argued.

Real projects (`log/fourclasses9.txt`, `log/realsum9.txt`), up to 1,200 methods each, 1,277 refused:

| Class | Renames | Share |
| --- | ---: | ---: |
| PHP refuses: a type outside the project declares the method as abstract | 129 | 10.1 % |
| PHP accepts, but other code runs: the type outside has its own method | 461 | 36.1 % |
| Behaviour stays, accepted by the last version | 113 | 8.8 % |
| All edits are known, but a call with an unknown name or receiver could reach the method: a person has to look | 304 | 23.8 % |
| Still refused, mostly a callable or a text such as `'Foo::run'` with this name | 270 | 21.1 % |

So 46 % of the refusals are right beyond doubt, and the biggest reason of all, a contract outside the project (47.5 %), hides nothing to gain. The trait rule is the one that is too strict, but it matters in 6 of the 15 projects only.

## The condition

The code is `cand.php` (`cand-1.php` to `cand-9.php` are the versions). It is a patch that a script makes on a copy of the planner, for this experiment only.

| | Rule |
| --- | --- |
| T | A method of a trait may be renamed if no `use ... { }` names it and a class of the project uses the trait. |
| G | The set of renamed methods grows until every type has all or none of its declarations in it. |
| K | No type that shares an object with the family has a method with the new name. |
| D | A dynamic call on such a type gives a warning. |
| A | Related anonymous classes are read from their file. |
| B | A related type that one file declares twice stops the rename if the declarations differ or write the name. |
| C | A callable stops the rename only if it can name a method of the family. |
| M | A text that is the old or the new name, where a method name is expected (`method_exists`, `ReflectionMethod`, `->method()` of a mock), gives a warning. |
| N | A call on an uncertain receiver whose name is written there warns only if it is the old or the new name. |

Every version was written down with a time and a hash before its test (`CONDITIONS*.md`), and tested with programs that nobody had looked at.

| Version | New programs | Newly accepted | Wrong among them | Why there was a next one |
| --- | ---: | ---: | ---: | --- |
| 1 (GT) | 800 | | some | hidden methods, dynamic calls |
| 2 (+K, D) | stopped | | 6 | anonymous classes |
| 3 | 12,000 | 7,689 | 0 | C not tested yet |
| 4 (+C) | 12,000 | 6,096 | 0 | false warnings in real projects |
| 5 (+N) | 12,000 | 4,391 | 0 | refuses everything in projects with anonymous classes in the tests |
| 6 (+A) | 12,000 | 4,208 | 0 | **3 of 23 renames crash doctrine-orm** |
| 7 (+B) | 4,800, stopped | 428 | 0 | refused 26 renames for nothing |
| 8 | 8,700, stopped | 893 | 0 | **18 of 60 renames change doctrine's test results** |
| 9 (+M) | 18,000 | 2,380 | 0 | none, declared the last one before the test |

The lesson of the versions 6 and 8: 0 wrong in thousands of generated programs did not mean 0 wrong in real code. Each time it was the test suite of a real project that found what the generator did not have.

## Real projects, version 9

| Project | Planned | Refused today | Newly accepted | Without N |
| --- | ---: | ---: | ---: | ---: |
| agent-edit | 900 | 80 | 14 | 14 |
| agent-kanban | 827 | 30 | 2 | 2 |
| agent-learning | 900 | 56 | 7 | 7 |
| agent-loop | 489 | 57 | 13 | 13 |
| agent-map | 900 | 135 | 18 | 18 |
| agent-recall-compiler | 900 | 80 | 1 | 1 |
| agent-session | 259 | 18 | 0 | 0 |
| agent-ui | 900 | 92 | 2 | 2 |
| laravel | 596 | 115 | 21 | 8 |
| phpmyadmin | 850 | 66 | 5 | 5 |
| doctrine-orm | 900 | 76 | 9 | 6 |
| carbon, with tests | 807 | 150 | 0 | 0 |
| monolog, with tests | 1,200 | 186 | 6 | 6 |
| phpunit | 900 | 44 | 2 | 2 |
| twig | 900 | 92 | 13 | 6 |
| **All** | 12,228 | 1,277 | **113 (8.8 %)** | **90 (7.0 %)** |

- "Without N": accepted only if the rename is safe with and without rule N. This is the part that is left after N failed ([RESULT-9.md](RESULT-9.md)).
- monolog without its tests in the map: 63 of 105. With them 6 of 186, because its tests call `$handler->{'has' . $method}`. A project has to be mapped with its tests, or the numbers are too good.

## Tests of the projects after each rename

One rename at a time in a copy, then the project's own tests (`vtest*.php`). As a control every fifth rename was also applied without its calls, which the tests have to notice.

| Project | Which renames | Tested | Same result | Another result |
| --- | --- | ---: | ---: | ---: |
| doctrine-orm (3,841 tests) | refused today, methods of traits, version 6 | 23 | 19 | 4 |
| | the same, version 9 | 19 | 19 | 0 |
| | a warning today, safe with rule N, version 9 | 92 | 90 | **2** |
| | a warning today, still one with version 9 | 19 | 1 | 18 |
| monolog (1,401 tests) | refused today, version 9 | 6 | 4 | 0, and 2 renamed tests that no longer run |
| carbon (5,730 tests) | refused today, a warning with version 6 | 60 | 30 | 30 |
| agent-learning (867 tests) | refused today, version 9 | 7 | 7 | 0 |
| agent-edit (tests that name a changed class) | refused today, version 9 | 14 | 14 | 0 |
| agent-map (the same) | refused today, version 9 | 14 | 14 | 0 |

- The 4 of version 6: 3 traits that a file declares twice, and `PaginatorQuery::getCountQuery`, which a test asks for with `ReflectionMethod`. Version 9 refuses the first three and warns about the fourth.
- In carbon all 60 plans have at least 77 warnings. The failures run through the warned calls, or through `method_exists`, reflection and names that are put together.
- Of the 18 renames in agent-map two were left out for time, and for two no test names a changed class.
- The tests noticed the control in 75 of 77 cases: doctrine-orm 33 of 34, carbon 10 of 10, monolog 2 of 2, agent-learning 3 of 3, agent-edit 14 of 14, agent-map 13 of 14. Where they do not notice it, "same result" says little.

## Holes in today's planner

Found on the way: the plan says "safe" and the program breaks. All six were checked by hand with the unchanged planner (`dyn.php`, `anon*.php`, `gap4.php`, `err2.php`, `twice.php` and their `.txt`). Not fixed.

1. A dynamic call `$o->$name()` where `$o` is a parent, child or interface of the family and has no declaration of its own: no warning.
2. An anonymous child class already has the new name.
3. `static::m()` on a private method, and a child class has its own `m`.
4. The new name is declared in an interface that comes in only through another interface: fatal error.
5. A static call to a method that the declared class does not have (`self::m()` in a closure that is bound later): the map keeps no name.
6. A class that one file declares twice, `if (...) { class X } else { class X }`: only one of them is changed.

In the 18,000 programs of version 9 today's planner says "safe" for 959 renames that do not keep the behaviour. With the rules K, A, B, D, M and N on every rename it is none of 1,875. The generator makes these shapes far more often than real code has them, so the share says nothing. In the real projects these rules take "safe" away from 665 of 9,535 renames (`log/moved9.txt`). 555 of them are in carbon, 522 of the 524 looked at because of hole 5 alone.

### Are these warnings right?

Renames that are "safe" today, one at a time, against the tests of the project:

| Project | With the new rules | Tested | Tests change |
| --- | --- | ---: | ---: |
| monolog | get a warning | 30 of 53 | **24** |
| monolog | stay "safe" | 30 of 851 | **0** |
| agent-ui | get a warning | 11 of 11 | 5 |

- 23 of the 24 are mocks of PHPUnit that get the name as a text, `->method('isHandling')` or `onlyMethods(['streamWrite'])`, and one is `ReflectionMethod`. This is rule M. agent-map says in general that it does not see such texts, but the plan does not name the places.
- The 6 false warnings in agent-ui are all for methods called `task`: rule M does not look at the class of the mock.
- Hole 6 is in doctrine-orm as it is today (`twice-doctrine.txt`): the plan for `XmlDriver::doLoadMappingFile` is "safe", changes the call in line 20 of `LoadMappingFileImplementation.php` and leaves the one in line 32, which runs with another version of doctrine/persistence. The tests do not notice it.
- The holes 2, 3 and 4 were seen in generated and hand-made programs only.

## Where the time goes

Experiment G named the search in files that are not PHP as a bottleneck. Its programs were all in one folder. In real projects it is not one: 0.1 to 2.5 % of a plan.

| Project | PHP files | Other files searched | Search in them | One plan today | Files parsed once | Share of the search |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| monolog | 228 | 13 | 7 ms | 2.2 s | 0.1 s | 0.3 % |
| twig | 290 | 0 | 2 ms | 2.0 s | 0.2 s | 0.1 % |
| agent-ui | 152 | 210 | 47 ms | 2.2 s | 0.2 s | 2.5 % |
| agent-kanban | 135 | 32 | 12 ms | 1.5 s | 0.2 s | 1.0 % |
| doctrine-orm | 474 | 3 | 13 ms | 3.9 s | 0.7 s | 0.4 % |
| phpmyadmin | 622 | 284 | 28 ms | 11.7 s | 0.4 s | 0.3 % |
| agent-map | 469 | 33 | 17 ms | 13.6 s | 0.4 s | 0.2 % |
| laravel | 1,767 | 119 | 19 ms | 28.5 s | 1.3 s | 0.1 % |
| phpunit | 1,010 | 12 | 11 ms | 55.7 s | 1.3 s | 0.1 % |
| agent-loop | 947 | 168 | 85 ms | 67.1 s | 2.1 s | 0.2 % |

- 93 to 99 % of a plan is the search for callables. The planner parses every PHP file of the map again for every method of the family, and twice: 938 files parsed for one method in agent-map, where 2 have the name in their text.
- "Files parsed once" asks the same questions once per file and name, and skips files whose text does not have the name. The plans were identical, `timing.php` stops if one is not. It is a trial, not a change of agent-map.
- Medians of 2 to 12 plans per project, on a machine where nothing else ran (`log/timing.txt`). Three plans of agent-map were repeated with the unchanged class: 10.5 to 12.4 seconds.
- The search alone, 7 runs each (`log/scan.txt`, `log/scan2.txt`): 1 to 120 ms in 19 projects, one run of symfony took 228 ms. In this workspace with all packages in one folder (1,082 Markdown files, 8.2 MB) 0.4 to 0.8 seconds, and 2.4 the first time. The column "pre ms" there is a shortcut that gives another result in some cases, so it was dropped.

## What this does not show

- A finite set of programs is no proof, and the versions above show that this is not a formality.
- A rename was planned with one new name that nobody uses.
- Reflection, strings, frameworks and files that are not PHP are outside of what agent-map claims to see. Rule M covers a part of it. Two of the renames that were tested are tests called `test`. After the rename PHPUnit does not find them any more.
- Of the 113 newly accepted renames 41 were run against tests: agent-edit 14, agent-map 14, agent-learning 7, monolog 6. In doctrine-orm all 19 accepted trait methods were run. laravel, phpmyadmin and twig are mapped without tests, and nothing was tested there.
- Projects were not chosen at random: eight are packages of this workspace.

## Files

- `RULES.md`, `CONDITIONS*.md`, `RESULT-9.md`, and `.time` with the time and the hashes.
- `raw/programs.tar.xz`: for every rename of the versions 3 to 9 the answers and the verdict. `ext.php <seed> 300 ...` makes the same programs again, with the environment variables named in the conditions.
- `raw/small.tar.xz`: the same for the programs without callers.
- `raw/real.tar.xz`: the plans of the real projects and the results of their tests.
- `log/`: the tables. `raw/SHA256SUMS` covers the archives. The maps (570 MB) are left out, `rmap.php` builds them.
- The scripts expect agent-map in `/home/user/agent-workspace/packages/agent-map` and the scripts of the experiments E and G next to them.
