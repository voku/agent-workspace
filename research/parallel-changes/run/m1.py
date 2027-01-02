"""M1: for each fix with new tests: the first older revision where the test fails while all parents pass.
usage: python3 -I m1.py <repo> <work> <since> <jobs> [limit]"""
import subprocess, sys, os, json, re, hashlib, threading, time, shutil, xml.etree.ElementTree as X
from concurrent.futures import ThreadPoolExecutor
REPO, W, SINCE, JOBS = sys.argv[1], sys.argv[2], sys.argv[3], int(sys.argv[4]); LIMIT = int(sys.argv[5]) if len(sys.argv) > 5 else None
ENV = {**os.environ, "COMPOSER_ALLOW_SUPERUSER": "1", "COMPOSER_NO_INTERACTION": "1", "COMPOSER_NO_AUDIT": "1", "COMPOSER_NO_SECURITY_BLOCKING": "1"}
def g(*a): return subprocess.run(["git", "-C", REPO, *a], capture_output=True, text=True, errors="replace").stdout
os.makedirs(W + "/vendors", exist_ok=True); os.makedirs(W + "/res", exist_ok=True); os.makedirs(W + "/run", exist_ok=True)
locks, glock = {}, threading.Lock()
def vendor(rev):
    key = hashlib.sha1((g("rev-parse", f"{rev}:composer.lock") + g("show", f"{rev}:composer.json")).encode()).hexdigest()[:14]
    d = f"{W}/vendors/{key}"
    with glock: lk = locks.setdefault(key, threading.Lock())
    with lk:
        if os.path.exists(d + "/.ok"): return d
        if os.path.exists(d + "/.bad"): return None
        os.makedirs(d, exist_ok=True)
        for f in ("composer.json", "composer.lock"): open(f"{d}/{f}", "w").write(g("show", f"{rev}:{f}"))
        for d2 in ("src", "tests", "bin"): os.makedirs(f"{d}/{d2}", exist_ok=True)
        for t in range(3):
            r = subprocess.run(["composer", "install", "-q", "--no-scripts", "--no-plugins", "--prefer-dist", "--ignore-platform-reqs"], cwd=d, env=ENV, capture_output=True, text=True)
            if r.returncode == 0 and os.path.exists(d + "/vendor/bin/phpunit"): break
            time.sleep(5 * (t + 1))
        else:
            open(d + "/.bad", "w").write(r.stderr[-2000:] + r.stdout[-2000:]); return None
        # the same version of a package is kept once on the disk
        for p in json.load(open(d + "/vendor/composer/installed.json"))["packages"]:
            a = f"{d}/vendor/{p['name']}"; s = f"{W}/store/{p['name'].replace('/', '~')}@{(p.get('dist') or p.get('source') or {}).get('reference') or p['version']}"
            if not os.path.isdir(a) or os.path.islink(a): continue
            with glock:
                if not os.path.exists(s): os.makedirs(W + "/store", exist_ok=True); subprocess.run(["cp", "-al", a, s], check=True)
                else: subprocess.run(["rm", "-rf", a], check=True); subprocess.run(["cp", "-al", s, a], check=True)
        open(d + "/.ok", "w"); return d
n = [0]
def run(src, F, files, names, to=90):
    """the tests `names` as they are in F, with the source of revision `src`"""
    v = vendor(src)
    if v is None: return {k: "novendor" for k in names}
    with glock: n[0] += 1; d = f"{W}/run/{os.getpid()}-{n[0]}"
    os.makedirs(d)
    e = {**ENV, "GIT_INDEX_FILE": d + ".idx"}; GD = g("rev-parse", "--absolute-git-dir").strip()
    def co(rev, *paths):
        subprocess.run(["git", f"--git-dir={GD}", "read-tree", rev], env=e, check=True)
        fs = subprocess.run(["git", f"--git-dir={GD}", "ls-files", "-z", "--", *paths], env=e, check=True, capture_output=True, cwd=d).stdout
        subprocess.run(["git", f"--git-dir={GD}", "checkout-index", "-q", "-z", "--stdin", f"--prefix={d}/"], env=e, check=True, input=fs, cwd=d)
    co(src, ":/", ":(exclude,top)tests", ":(exclude,top).agent-loop/learning"); co(F, ":(top)tests"); os.remove(d + ".idx")
    subprocess.run(["cp", "-al", v + "/vendor", d + "/vendor"], check=True); os.makedirs(d + "/.tmp")
    flt = "/::(" + "|".join(sorted(names)) + ")( with data set.*)?$/"; out = {}
    for f in files:
        j = f"{d}/j.xml"
        try: subprocess.run(["php", "-d", "memory_limit=1G", "vendor/bin/phpunit", "--no-progress", "--do-not-cache-result", "--log-junit", j, "--filter", flt, f], cwd=d, capture_output=True, timeout=to, env={**ENV, "TMPDIR": d + "/.tmp"})
        except subprocess.TimeoutExpired: pass
        if os.path.exists(j):
            try: root = X.parse(j).getroot()
            except X.ParseError: root = None
            if root is not None:
                for t in root.iter("testcase"):
                    k = t.get("name").split(" with data set")[0]
                    s = "skip" if t.find("skipped") is not None else "fail" if t.find("failure") is not None else "error" if t.find("error") is not None else "pass"
                    # one data set that does not pass counts for the whole test
                    if out.get(k) in (None, "pass", "skip"): out[k] = s if out.get(k) != "pass" or s in ("fail", "error") else "pass"
            os.remove(j)
    subprocess.run(["rm", "-rf", d])
    return {k: out.get(k, "missing") for k in names}
def one(F):
    o = f"{W}/res/{F}.json"
    if os.path.exists(o): return json.load(open(o))
    P = g("rev-parse", F + "^").strip(); files, names = [], set()
    for f in g("diff", "--name-only", "--diff-filter=AM", P, F, "--", "tests").split():
        if not f.endswith("Test.php"): continue
        nn = set(re.findall(r"^\+\s+(?:final )?public function (test\w+)", g("diff", "-U0", P, F, "--", f), re.M)) - set(re.findall(r"^-\s+(?:final )?public function (test\w+)", g("diff", "-U0", P, F, "--", f), re.M))
        if nn: files.append(f); names |= nn
    r = dict(fix=F, subject=g("log", "-1", "--format=%s", F).strip(), names=sorted(names), files=files)
    if names:
        memo = {}
        def st(rev, ks):
            need = [k for k in ks if k not in memo.setdefault(rev, {})]
            if need: memo[rev].update(run(rev, F, files, set(need)))
            return memo[rev]
        at = st(F, names); ok = [k for k in names if at[k] == "pass"]
        before = st(P, ok) if ok else {}; red = [k for k in ok if before[k] in ("fail", "error")]
        r.update(at_fix=at, before=before, red=red, found=[])
        chain = g("rev-list", "--first-parent", P).split()
        left = list(red); prev = {k: 0 for k in red}
        good = {}
        for ix in [i for i in (1, 3, 10, 30, 100, 250) if i < len(chain)]:
            if not left: break
            s = st(chain[ix], left)
            for k in list(left):
                if s[k] == "pass": good[k] = ix; left.remove(k)
                else: prev[k] = ix
        for k, hi in good.items():
            def first_bad(ch, lo, hi):
                while hi - lo > 1:
                    m = (lo + hi) // 2
                    if st(ch[m], [k])[k] == "pass": hi = m
                    else: lo = m
                return ch[lo]
            ch, lo, trail = chain, prev[k], []
            while True:
                b = first_bad(ch, lo, hi); par = g("rev-list", "--parents", "-1", b).split()[1:]; trail.append((b, [st(p, [k])[k] for p in par]))
                if len(par) < 2 or trail[-1][1][1] == "pass" or len(trail) > 6: break
                # the other side was broken already: go on there, back to where it left this side
                ch = g("rev-list", "--first-parent", par[1]).split(); base = g("merge-base", par[0], par[1]).strip()
                lo = 0
                hi = next((i for i, c in enumerate(ch) if st(c, [k])[k] == "pass"), None) if len(ch) < 40 else next((i for i in (1, 2, 4, 8, 16, 32, 64) if i < len(ch) and st(ch[i], [k])[k] == "pass"), None)
                if hi is None: break
            r["found"].append(dict(test=k, distance=good[k], trail=trail, interference=len(trail[-1][1]) > 1 and all(x == "pass" for x in trail[-1][1])))
        r["runs"] = len(memo)
    json.dump(r, open(o, "w"), indent=1); return r
rows = [x.split(" ", 1) for x in g("log", "--no-merges", f"--since={SINCE}", "--format=%H %s", "origin/main", "--", "src").strip().split("\n")]
fx = [h for h, s in rows if not re.match(r"(feat|chore|docs|test|ci|refactor|style|build|deps|perf|break|release)\b", s, re.I)]
print(len(rows), "commits on src,", len(fx), "looked at", flush=True)
fx = fx[::max(1, len(fx) // LIMIT)] if LIMIT else fx
t0 = time.time()
def safe(F):
    try: return one(F)
    except Exception as e: print("ERR", F[:8], repr(e)[-300:], flush=True); return None
with ThreadPoolExecutor(JOBS) as ex:
    for i, r in enumerate(ex.map(safe, fx)):
        if r and r.get("found"):
            for f in r["found"]: print(r["fix"][:8], r["subject"][:80], "|", f["test"][:70], "| broken by", f["trail"][-1][0][:8], f["trail"][-1][1], "INTERFERENCE" if f["interference"] else "", flush=True)
        if i % 20 == 19: print(f"# {i+1} done, {time.time()-t0:.0f}s", flush=True)
R = [json.load(open(f"{W}/res/{F}.json")) for F in fx if os.path.exists(f"{W}/res/{F}.json")]
print("with new tests", sum(1 for r in R if r["names"]), "| failed before the fix", sum(1 for r in R if r.get("red")), "| passed earlier", sum(1 for r in R if r.get("found")), "| interference", sum(1 for r in R if any(f["interference"] for f in r.get("found", []))), f"| {time.time()-t0:.0f}s")
