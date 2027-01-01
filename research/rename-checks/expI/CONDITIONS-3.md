# Version 3 of the condition

Version 2 was tried on new programs (`ext.php`, seeds from 100). The run was stopped after the parts that `ext/version2.txt`
sums up, because it had failed: 6 newly accepted renames are wrong or refused by PHP. In all of them an anonymous class
below the family has the new name or a method `m` of its own. The map lists an anonymous class, but not its methods, so
version 2 took it for a class without methods. Today's planner has the same gap: `new class extends A { function zz() }`
does not stop the rename of `A::m` to `zz`.

Version 3 changes only **K**: an anonymous class that shares an object with the family and is not itself part of the family
stops the rename.

Test: new programs, seeds from 200, none of them looked at before.
