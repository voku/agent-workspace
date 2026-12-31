# Version 9: a method name as a text

N takes warnings away that cannot be right. The tests of doctrine-orm show that this is not enough: of the first 28 renames that N
makes safe, 6 change the test results. Every one of the first four has the name as a text, `->method('executeInserts')` of a
PHPUnit mock. agent-map says that it does not see such texts. But a warning about something else happened to be there, and N
takes it away. So N, by the rules, fails without a replacement.

- **M**: a text that is the old or the new name gives a warning if it stands in the arguments of something that takes method names:
  `method_exists`, `is_callable`, `new ReflectionMethod`, `getMethod`, `hasMethod`, and `method`, `onlyMethods`, `createPartialMock`,
  `createConfiguredMock`, `shouldReceive` and the like of PHPUnit and Mockery. The class is not looked at.

Why not every text: measured on accepted plans of five packages, 0 to 15 % have the name as some text, 0 to 1.4 % at such a place.

The generator got functions that ask for the name (`MORE=4` with, `MORE=5` without types that are declared twice).
The test of version 8 was stopped for this, 29 of 60 parts were done (`ext/v8/summary.txt`, nothing wrong).

Test: new programs, seeds 800-829 with `MORE=4 ANON=30` and 830-859 with `MORE=5 ANON=30`: KABDNM, GTKABDNM and GTKABDCNM on
every rename. Then all real projects, and the tests of doctrine-orm, carbon and some of the own packages.
This is the last version. If it fails, the result is that it failed.
