# Version 6: anonymous classes are read, not refused

The map of carbon together with its tests showed what the small programs could not: tests often have `new class extends Carbon`,
and rule K refused every rename that has an anonymous class below it. Of 146 refused renames of a sample, 146 stayed refused.

- **A**: the methods of a related anonymous class are read from its file (today's planner reads such classes from their file too).
  It must be found exactly once at the lines that the map has. It stops the rename if it is not in the family and writes a
  method of the old or of the new name itself. If it is not found, it stops the rename as before.

Version 5 without A stays recorded: 12,000 programs, nothing wrong among 4,391 newly accepted ones.
Known before this test: N alone is wrong (13 of 34,731), because it takes away a warning that was right for a wrong reason.
N is only looked at together with K and D from here on.

Test: new programs, seeds from 500, `MORE=2 ANON=60` (60 % of the programs have an anonymous class instead of 18 %):
KADN and GTKADCN on every rename, and GTKADN. Then the real projects again.
