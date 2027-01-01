# Version 2 of the condition

Version 1 (+GT) was tried on 800 programs with callers (`ext.php`, seeds 1 to 3). It fails: it accepted new wrong renames.
- A class that uses the trait and has a method with the new name: the renamed trait method is hidden by it.
- A dynamic call (`$o->$name()`) on a class that has the method only through the trait gave no warning.

The second hole is in today's planner too, without any trait: the receiver counts only if it is a class of the family itself.

Version 2, **+GTKD**, adds to a rename that today's planner refuses:
- **K**: no type that shares an object with the family (all below its types, and all above those) has a method of the new
  name. An anonymous class among them whose methods the map does not list stops the rename.
- **D**: a dynamic call gives a warning (`review_required`) if its receiver is any of those types.

Change of the generator: `ext.php` now takes out callers that PHPStan reports as an error in the program as it is (a method that the
declared type does not have or that is private there) and callers that throw. Dynamic calls stay.

A result counts as wrong only if the plan is "safe". Test: new programs, seeds from 100, none of them looked at before.
The accepted renames of today that are wrong are counted apart: they are not caused by the condition.
