# Experiment M: rules, written before anything was measured (2027-01-02)

Known when this was written: the results of Experiment L (1,014 merges with work on both sides, 693 without a conflict; 587 of
them with known checks, 30 failed, none because two changes fit as text and not as code).
Not known: everything below.

**Interference** is a merge without a conflict where a test passes on both parents and fails on the merge. Nothing else counts:
not a conflict, not a fault that one side brought along.

**M1. Does it happen, unseen by our checks?** Experiment L could only see what CI saw at the time. So: take every fix in agent-loop
since 2026-12-01 that came with a new test, run that test on older revisions, and search for the first revision that fails
while all its parents pass. If that revision is a merge, it is interference that CI missed.

**M2. How often would a warning be raised for nothing?** For every clean merge with PHP changes in `src` on both sides: does one side
change a file, or a method/constant/property, that the other side changes or names? Passes when it warns on at most 10 % of the
harmless merges and finds the cases of M1, if there are any.

**M3. Could test results be kept after a merge?** Record which files each test file of agent-loop really opens or looks for. After
a merge, the result of a test file stays valid when the other side changed none of them. Passes when it saves at least
30 % of the test time over the real merges, compared with the plain rule "same tree, same result", and misses nothing.
If less is saved, the question of missed results is not looked at.

**M4. Small programs.** The nine pairs of the proposal, each side valid alone. Which of these see the broken combination:
Git, PHPStan, the tests that both sides brought along? This shows what a tool can see, not how often it happens.

**M5. Changes that a merge lost.** (Added before anything was measured, after reading agent-loop #1497: a merge without a conflict undid
five files and removed their tests, so the tests that were left passed.) For all 1,014 merges: a test method or a method in `src`
that one parent has and the merge does not, although the other side did not remove it. #1497 (merge 019f5a29) has to be found,
otherwise the check is wrong.
