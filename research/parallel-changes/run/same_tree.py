"""How many merges into main have exactly the files of the branch that was merged? usage: same_tree.py <repo> <since> <until>"""
import subprocess, sys
R, S, U = sys.argv[1:4]
def g(*a): return subprocess.run(["git", "-C", R, *a], capture_output=True, text=True).stdout
T = dict(l.split() for l in g("log", "--all", "--format=%H %T").splitlines())
M = [l.split() for l in g("log", "--first-parent", "--merges", f"--since={S}", f"--until={U}", "--format=%H %T %P", "origin/main").splitlines()]
same = [m for m in M if len(m) == 4 and m[1] == (T.get(m[3]) or g("rev-parse", m[3] + "^{tree}").strip())]
print(f"{len(M)} merges into main from {S} to {U}, {len(same)} with the tree of the merged branch ({100*len(same)/len(M):.0f} %)")
