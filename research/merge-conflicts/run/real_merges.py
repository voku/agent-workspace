"""Every two-parent merge in the real histories, done again by Git without a person (git merge-tree, strategy ort).

Says for each: clean or conflict, whether Git's result is what was committed, and which files conflicted.
usage: python3 -I real_merges.py <repo> <out.jsonl>"""
import subprocess, sys, json, os
repo, out = sys.argv[1], sys.argv[2]
def git(*a, ok=(0,)):
    r = subprocess.run(["git", "-C", repo, *a], capture_output=True, text=True, errors="replace")
    if r.returncode not in ok: raise RuntimeError(f"{a}: {r.returncode} {r.stderr[:300]}")
    return r
rows = git("log", "--merges", "--format=%H %P", "origin/main").stdout.split("\n")
with open(out, "w") as f:
    for row in rows:
        p = row.split()
        if len(p) != 3: continue
        m, a, b = p
        base = git("merge-base", a, b, ok=(0, 1)).stdout.strip()
        if not base: continue
        ahead_a = int(git("rev-list", "--count", f"{base}..{a}").stdout); ahead_b = int(git("rev-list", "--count", f"{base}..{b}").stdout)
        r = git("merge-tree", "--write-tree", "--name-only", "--no-messages", a, b, ok=(0, 1))
        lines = r.stdout.strip().split("\n")
        tree = git("rev-parse", f"{m}^{{tree}}").stdout.strip()
        f.write(json.dumps({"repo": os.path.basename(repo), "merge": m, "a": a, "b": b, "base": base, "ahead_a": ahead_a, "ahead_b": ahead_b,
                            "clean": r.returncode == 0, "same_tree": lines[0] == tree, "files": lines[1:] if r.returncode else []}) + "\n")
