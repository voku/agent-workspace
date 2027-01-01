# Experiment G: rules, written before any result

Question: can a few observations of a rename tell which checks may be left out, without missing an unsafe rename?

## What is checked
A row is one rename: a program with one method name `m`, and one declaration of it. The check of a row is: build the map,
ask the planner, apply a `safe` plan, let PHP load and run the program. A row is *broken* when the plan is `safe` and PHP
does not load the result, or a call reaches another declaration. PHP decides, never the planner.

## Data
- Training: every accepted program with 1 to 3 types (1,400 programs).
- Holdout 1: every accepted program with 4 types (47,150).
- Holdout 2, looked at only after holdout 1 and with nothing changed: a random sample of accepted programs with 5 types,
  and the 8,778 random renames of Experiment E (two method names, up to 12 types).
- Planner versions: `current` (main), `old` (before #297, with its two real bugs), and mutants.
- Mutants are made mechanically, not picked: every `if` of the family and trait rules forced true and forced false, every
  `&&`/`||` cut to each side, every `+` of two sets cut to each side, every added blocker dropped; and in the map every
  pair (relation kind, kind of source, kind of target) dropped, and reduced to the first target of each source.
  A mutant counts when at least one row of the training set or holdout 1 is broken with it.

## Observations
Defined as a grid, not picked, because I know the two real bugs and could otherwise build them in.
- S, read from the text. Kind and form of the declaration, abstract owner. Then for each relation to the owner (class above,
  class below, class with a common parent, interface above, interface below, implementing class, own trait, trait of a class
  above, trait of a class below, user of the trait, interface of a class below, anything else) and each form of `m` there
  (abstract, public, protected, private, none): 0, 1, or 2 and more.
- P, PHP runs the original program: how many types resolve to the declaration, how many calls run it, if a call through a
  child, a parent, an interface runs it, if a call as the owner runs something else.
- R, PHP runs the program with only this one declaration renamed: does it load, do all calls stay the same, what becomes
  visible under the old name.
- What the planner says is never an observation, because it is what is tested.

## Selections, made on the training set only
A all; B random subsets of the same size as C (20 draws); C greedy partition refinement; D greedy set cover over
distinguishable pairs; E exact minimum, if it can be computed; F the structural classes of Experiment E (drop types that
cannot matter, then compare up to renaming). C and D also in a second form that separates only broken from not broken rows
of `old`. S alone, S+P and S+P+R, because P and R cost PHP runs.

## Use of a selection
- Carry over: with 3 types all rows are checked. A row with more types is left out when its class was seen there and no row
  of the class was broken. An unseen class is UNKNOWN and is checked. A class with broken and other rows is never left out.
- One per class: only the first row of each class of the larger programs is checked.

## Baselines
Full check; only the 3-type test that exists; a random sample of rows with the same cost.

## Passed only if, for one selection and one use
1. The measured time of the whole check falls by at least 30%, building the observations included.
2. No broken row is missed, for `old` and for every mutant, in holdout 1. A row is missed when it is left out and its class
   was taken as good.
3. The same selection, unchanged, also passes 1 and 2 in holdout 2.
4. It finds at least one faulty version that the 3-type test does not find.
Reported apart, not as a pass: how many faulty versions are found at all (a test only has to fail once).
A result on a finite set is not a proof for programs outside of it.
