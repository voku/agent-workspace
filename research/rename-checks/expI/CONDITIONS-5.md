# Version 5: condition N

The real projects show warnings that cannot be right. `$grammar->pragma($key)` is "dynamic" for the map, because the declared
type has no such method, but the name is written there. If it is neither the old nor the new name, the rename cannot change
the call. Today's planner still gives the warning "cannot prove which runtime method name is used" if the receiver is a class of
the family, and rule D would give it for all related types.

- **N**: a call on an uncertain receiver whose name is written in the code gives a warning only if it is the old name (as
  today) or the new one, whatever the receiver is.

Corrected after a first trial (seed 950, 200 programs) and before the test: at first the new name counted only on related
types. `method_exists($o, 'zz') ? $o->zz() : ...` starts to call the method after the rename, also where PHPStan takes the
call for dead code and names no type.

N on its own (+N) changes plans of today from `review_required` to `safe`, so it is applied to all plans, not only to refused
ones. Tested: +N, +KDN (today's planner with the gaps closed and the false alarms gone) and +GTKDCN.

The generator got calls of another name and of the new name behind `method_exists` (`MORE=2`). New programs, seeds from 400.
In the real projects PHPStan checks renames that N makes safe.
