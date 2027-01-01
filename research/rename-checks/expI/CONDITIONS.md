# The trial conditions, fixed before the programs of 4 and 5 types were judged

Found on the 1,400 programs of 1 to 3 types (2,877 renames). The code is `cand.php`, its hash is in `CONDITIONS.time`.

- **T**: a method of a trait may be renamed if no `use ... { }` of the project names it or the new name, and a class of the
  project uses the trait. All other checks of the planner stay.
- **G**: the family grows until every type has all or none of its declarations of the name in it, its own and the ones
  that come from above (parents, interfaces, traits). A trait method that today "would come to light" is then renamed too.
- **+GT**: today's planner decides first. Only a rename that it refuses is planned again with G and T. This is the
  condition under test, because it leaves every plan of today as it is.
- **+T** and **GT** are measured next to it: only the first half, and G for all renames.
- **C**: a callable stops a rename only if it can name a method of the family: the class in the text (`[Foo::class, 'm']`,
  `[$this, 'm']`, `'Foo::m'`) is known and neither it nor a class below it has one of the renamed methods. A callable on an
  unknown value stops the rename as today. The small programs have no callables, so C is tested in real projects
  and with programs written for it.

Known at this point for 1 to 3 types: today 862 accepted (3 of them wrong), +T 1,946 (44 wrong), +GT 2,605 (the 3 of today),
GT 2,605 (none wrong). What +GT refuses is only the rename in a trait that no class uses.
