"""M1, summary: what became of the fixes, and which kind of revision broke the tests. usage: m1_sum.py <repo> <res directory>"""
import json, glob, subprocess, sys, collections
R, D = sys.argv[1], sys.argv[2]
def g(*a): return subprocess.run(["git", "-C", R, *a], capture_output=True, text=True).stdout.strip()
A = [json.load(open(f)) for f in sorted(glob.glob(D + "/*.json"))]
new = [r for r in A if r["names"]]; red = [r for r in new if r.get("red")]
print(len(A), "fixes |", len(new), "with new test methods |", len(red), "where a new test passes with the fix and fails right before it")
K = collections.Counter(); why = collections.Counter(); rows = {}
for r in red:
    f = r.get("found") or []
    if not f: K["the test passes at none of the revisions looked at (1, 3, 10, 30, 100 and 250 steps back on main)"] += 1; continue
    K["a revision that broke it was found"] += 1
    for x in f: rows.setdefault((r["fix"], x.get("rev") or x.get("broken") or str(x)[:60]), x)
for k, v in K.items(): print("  ", v, k)
print("tests in these:", sum(len(r["red"]) for r in red), "| states right before the fix:", dict(collections.Counter(r["before"][k] for r in red for k in r["red"])))
for (F, b), x in sorted(rows.items()):
    print("  ", F[:8], "broken by", json.dumps(x)[:260])
