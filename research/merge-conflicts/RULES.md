# Experiment L: rules, written before the approaches are compared (2027-01-01)

Known when this was written: how often plain Git conflicts in the real merges, and in which files. Not known: how any other approach does.

**Data.** Every merge commit with two parents in the 12 repositories, where both sides have commits the other does not have
("parallel work"). Nothing generated. The judge is what was really committed as the merge.

**A conflict is unnecessary** when nobody had to decide anything about the content: the committed file is the common base with
the lines both sides added and without the lines either side removed, in any order (empty lines do not count).

**A merge is wrong** when an approach reports no conflict and its file differs from the committed one in more than the order of
lines. For a changelog, an entry below another version heading than in the committed file is wrong too.
A clean merge that was committed differently is looked at by hand: a person can also add a change of their own to a merge.

**Approaches.**
A. Git, as it is (ort, diff3).
B. Refuse when both sides changed the same file (what source hashes do).
C. Fugue order on lines: what both sides wrote at one place is kept, one side after the other, never mixed. Never a conflict.
U. `merge=union` of Git, for CHANGELOG.md only. Exists already, one line in `.gitattributes`.
D. Merge by symbols: mergiraf (an existing tool) for the files it knows, Git for the rest.

**Success** (from the proposal): at least 30 % fewer unnecessary conflicts than B *and* than A, with no wrong merge more than A has.
The simplest approach that passes wins. C or D must beat U to be worth anything.

**Clean but wrong.** For merges that Git did without a conflict: did a check fail on the merge commit that had passed on both
parents? Only what GitHub still knows is counted, and every hit is read.
