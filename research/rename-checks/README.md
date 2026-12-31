# Can the checks of a method rename become cheaper, or accept more?

Measurements about the method rename of `voku/agent-map`. Nothing here is built, run by CI or used by a package. The scripts are kept as they ran.

| Experiment | Question | Result |
| --- | --- | --- |
| [G](expG/README.md), 2026-12-31 | Can a few observations tell which checks may be left out? | **No.** Not implemented. |
| [I](expI/README.md), 2026-12-31 | Are renames refused that are safe? Where does the time of a plan go? | **Yes, 7 to 9 % of them. The condition did not pass**, nothing implemented. Found on the way: renames that are "safe" and break tests, and plans that take a minute because files are parsed again and again. |
