# Version 8: B stops less

The first try of version 7 on doctrine-orm stopped 26 renames in `ClassMetadata` that today's planner accepts with a warning. The
class uses a trait that is declared twice, but neither declaration writes the name, and both have the same parents.
The test of version 7 was stopped for this after 16 of 60 parts (`ext/v7a`, nothing wrong until then).

- **B**, now: a type that one file declares more than once stops the rename if one of the declarations writes the old or the new
  name (as a method, a call or a text), or if the declarations differ in what they extend, implement or use, and one of these
  types or the type itself shares an object with the family. A trait use with `{ ... }` counts as different.

Test: as planned for version 7, with new seeds: 640-679 with `MORE=3 ANON=30`, 720-739 with `MORE=2 ANON=30`.
