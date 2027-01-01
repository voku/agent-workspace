# Version 7: types that are declared twice

Version 6 fails. The programs of the generator found nothing wrong (12,000 programs, 4,208 newly accepted), but the tests of
doctrine-orm did: of 23 newly accepted renames of trait methods, 3 make the program crash. The traits are declared twice in one
file, `if (...) { trait X } else { trait X }`, for two versions of another package. The map has one of the two, so the plan
changes only that one. The generator did not have this. Today's planner has the same hole with classes (`twice.php`).
A 4th rename breaks a test that asks for the method with `new ReflectionMethod(...)`. agent-map says that it does not see
reflection, so this one is reported and not counted against the condition.

- **B**: a type that one file declares more than once stops the rename if the type, or a type that one of its declarations names,
  shares an object with the family, or if one of the declarations writes the old or the new name.

The generator got the shape (`MORE=3`): 30 % of the types are declared twice, with other texts, a method more or less, or a
trait less, and 12 % of the calling functions are written twice. Each program runs in both branches, before and after.

Test: new programs, seeds from 600, `MORE=3 ANON=30`: KABDN and GTKABDCN on every rename, and GTKABDN.
And more programs without the new shape, seeds from 700, `MORE=2 ANON=30`, because B stops nearly everything where it applies.
Then doctrine-orm and carbon with their tests again.
