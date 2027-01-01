# Experiment I: rules, written before any rename was classified

Known when this was written: Experiment G, and which blockers refuse how many renames of the small programs. There are two:
"trait method" (the family has a method of a trait) and "uncover" (a trait method of the old name could come to light).
The blockers in the real projects were still being counted. No refused rename had been judged.

Question: does agent-map refuse renames that can be shown to be safe, and is there a more precise condition that accepts
them without accepting a single wrong one?

## What is judged
A rename is a set F of declarations of `m` that all get the new name, in one program. For a refused rename F is the family
that the planner itself worked out. Also judged: every other set F of the same program, to see if another family would do.

## The judge
PHP, never the planner. That PHP loads the changed program is not enough. A caller knows a declared type D and has an object X
that is a D. What it wrote before was the name that D has, and after the rename it writes the new name if the declaration
that D had is in F, and the old name if not. It must reach the same declaration as before. The same is asked for calls
without dispatch (`parent::`, `self::`, private).
A type that cannot be created has no object. So each abstract class, interface and trait gets an ordinary class that
extends, implements or uses it and writes the methods it is asked for.

## The four classes
- **unsafe**: PHP refuses the changed program.
- **wrong**: PHP loads it, but a call reaches another declaration, or one contract becomes two (the ordinary class needs two
  methods where it had one), or an ordinary class that worked before no longer loads.
- **preserving**: all calls reach the same, and no type whose method got the new name still answers to the old one.
- **open**: all calls reach the same, but a type whose method got the new name still answers to the old name with another
  declaration. A use that the map does not see would silently run something else. Safe only if there is no such use, and
  the map cannot show that.

## Data
- To find conditions: all programs of 1 to 3 types.
- To test them, looked at only when the conditions are fixed: all programs of 4 types, the random ones of 5 types, and
  programs with what the generator lacks and the blocker is about: `insteadof`, `as`, calls through `$this`, `self`, `static`,
  `parent` and typed variables, calls inside traits. There the real plan is applied and the program runs before and after.
- Real projects: the packages of this workspace and public ones. They show which blockers matter in practice.

## A condition is worth proposing only if
1. every rename that is accepted today stays accepted with the same family;
2. no newly accepted rename is unsafe or wrong, in any of the data. One is enough to fail;
3. no newly accepted rename is open. A condition that accepts open ones is reported apart, not as a pass;
4. it accepts at least 10 % of the refused renames in the real projects, and there the changed code has no new PHPStan error,
   and the tests of the project give the same result.
Refused renames that stay refused are reported with their class.

## Not part of this
No change of agent-map. A finite set of programs is no proof.
