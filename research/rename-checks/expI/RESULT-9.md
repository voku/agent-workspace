# Result of version 9: it fails

Written after the test. RULES.md and CONDITIONS-9.md were not changed.

1. **Rule N fails point 2 of the rules** (one wrong rename is enough). In doctrine-orm it makes 92 of 223 planned renames
   "safe" that have a warning today. The tests of doctrine-orm give the same result for 90 of them and another one for 2:
   `Region::getMultiple` and `FileLockRegion::getMultiple`, one family. A test class written by hand stores its calls under
   `__FUNCTION__`, and the test puts the answer there with `addReturn('getMultiple', ...)`. Rule M does not know `addReturn`.
   Today's plan has 22 warnings for this rename. None of them points at that place, so today's answer is right by accident.
2. **Point 4 fails too**: in the real projects 113 of 1,277 refused renames are accepted, 8.8 %. The rules ask for 10 %.
   In version 6 it was 12.6 %. 63 of those were in monolog, mapped without its tests. With its tests in the map 6 are left,
   because the tests call `$handler->{'has' . $method}`.
3. Points 1 to 3 hold for the renames that are refused today: none of the newly accepted ones was wrong, in the programs
   and in the tests that were run.

Because N fails, the renames that are refused today are also counted without its help: accepted only if they are safe with
N and without N (`final9.php`). This accepts a part of what was tested and nothing else, so it cannot add a wrong one.

No version 10. Three ideas came up while looking at the failures and were **not** tried as a condition:
- The map loses a name that is written at the call when the declared class does not have the method (`self::gone()`). In carbon
  one such line in a trait of the tests gives nearly all of the 555 renames a warning that are safe today and not with KABDNM.
- `$handler->{'has' . $method}` can only reach names that start with `has` (`warncause.php` counts how often this matters).
- A method that uses `__FUNCTION__` or `__METHOD__` depends on its own name.
