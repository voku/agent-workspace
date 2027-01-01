"""Compares ways to merge on the real parallel merges; the committed merge is the judge. See RULES.md.

usage: python3 -I compare.py <repo> <m-repo.jsonl> <out.jsonl> [mergiraf]"""
import subprocess, sys, json, os, re, tempfile, collections, time
repo, src, out = sys.argv[1:4]
giraf = sys.argv[4] if len(sys.argv) > 4 else None
def git(*a, ok=(0,)):
    r = subprocess.run(["git", "-C", repo, *a], capture_output=True)
    if r.returncode not in ok: raise RuntimeError(f"{a}: {r.returncode} {r.stderr[:300]!r}")
    return r
def tree(c):
    d = {}
    for e in git("ls-tree", "-r", "-z", c).stdout.split(b"\0"):
        if e:
            meta, path = e.split(b"\t", 1); d[path.decode("utf-8", "replace")] = meta.split()[2].decode()
    return d
def text(blob): return git("cat-file", "blob", blob).stdout.decode("utf-8", "replace").split("\n")
HUNK = re.compile(r"^@@ -(\d+)(?:,(\d+))? \+(\d+)(?:,(\d+))? @@")
def hunks(x, y):
    """[(first base line, lines removed, lines added)], base lines counted from 0."""
    if x == y: return []
    res = []; new = None
    for l in git("diff", "-U0", "--no-color", "--no-ext-diff", "--no-textconv", x, y).stdout.decode("utf-8", "replace").split("\n"):
        h = HUNK.match(l)
        if h:
            s, c = int(h[1]), int(h[2] if h[2] is not None else 1)
            new = []; res.append((s - 1 if c else s, c, new))
        elif new is not None and l.startswith("+"): new.append(l[1:])
    return res
def fugue(base, ha, hb):
    """Both runs at one place, one after the other; a line is gone when one side removed it. A change both made counts once
    (kinder than Fugue, where two writers of the same text leave it there twice)."""
    gone = set(); ins = collections.defaultdict(list)
    for side, hs in ((0, ha), (1, hb)):
        for s, c, new in hs:
            gone.update(range(s, s + c))
            if new and new not in ins[s]: ins[s].append(new)
    res = []
    for i in range(len(base) + 1):
        for run in ins.get(i, []): res += run
        if i < len(base) and i not in gone: res.append(base[i])
    return res
HEAD = re.compile(r"^## ")
def bag(lines, log):
    c = collections.Counter(); head = ""
    for l in lines:
        l = l.rstrip()
        if not l: continue
        if log and HEAD.match(l): head = re.sub(r"[\[\]]", "", l).split(" - ")[0].strip()
        c[(head, l) if log else l] += 1
    return c
def judge(res, want, log):
    if res == want: return "same"
    return "order" if bag(res, log) == bag(want, log) else "other"
def run3(cmd, blobs):
    with tempfile.TemporaryDirectory() as d:
        names = []
        for n, b in zip(("a", "o", "b"), blobs):
            p = os.path.join(d, n + cmd[1]); open(p, "wb").write(git("cat-file", "blob", b).stdout); names.append(p)
        t = time.perf_counter(); r = subprocess.run(cmd[0](*names), capture_output=True); dt = time.perf_counter() - t
        return r.returncode, r.stdout.decode("utf-8", "replace").split("\n"), dt
with open(out, "w") as f:
    for line in open(src):
        m = json.loads(line)
        if not (m["ahead_a"] and m["ahead_b"]): continue
        o, a, b, w = (tree(m[k]) for k in ("base", "a", "b", "merge"))
        both = [p for p in set(a) | set(b) | set(o) if a.get(p) != o.get(p) and b.get(p) != o.get(p)]
        rec = {k: m[k] for k in ("repo", "merge", "a", "b", "base", "clean", "same_tree")}; rec["files"] = []
        for p in sorted(both):
            e = {"path": p, "git_conflict": p in m["files"]}
            rec["files"].append(e)
            if a.get(p) == b.get(p): e["kind"] = "identical"; continue
            if not (p in a and p in b and p in o and p in w): e["kind"] = "added_or_deleted"; continue
            log = os.path.basename(p) == "CHANGELOG.md"
            e["kind"] = "changelog" if log else (os.path.splitext(p)[1] or "none")
            base, want = text(o[p]), text(w[p]); ha, hb = hunks(o[p], a[p]), hunks(o[p], b[p])
            fu = fugue(base, ha, hb)
            # Nobody decided anything: committed = base with both additions and without both removals, in any order.
            e["unnecessary"] = bag(fu, False) == bag(want, False)
            e["fugue"] = judge(fu, want, log)
            rc, res, _ = run3((lambda x, y, z: ["git", "merge-file", "-p", x, y, z], ""), (a[p], o[p], b[p]))
            e["git"] = "conflict" if rc else judge(res, want, log)
            if log:
                rc, res, _ = run3((lambda x, y, z: ["git", "merge-file", "-p", "--union", x, y, z], ""), (a[p], o[p], b[p]))
                e["union"] = judge(res, want, log)
            if giraf and not log:
                rc, res, dt = run3((lambda x, y, z: [giraf, "merge", y, x, z, "-p", p], os.path.splitext(p)[1]), (a[p], o[p], b[p]))
                e["giraf"] = ("conflict" if rc == 1 else f"rc{rc}") if rc else judge(res, want, log); e["giraf_s"] = round(dt, 3)
        # Rest of the merge: files that only one side changed, and that were committed differently (a person's own change).
        e2 = [p for p in set(a) | set(b) | set(w) if p not in both and w.get(p) != (a.get(p) if a.get(p) != o.get(p) else b.get(p))]
        rec["own_changes"] = sorted(e2)[:20]
        f.write(json.dumps(rec) + "\n")
