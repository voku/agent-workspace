"""M3: which files of the project does each test file open, look for or list? usage: trace.py <checkout> <out.jsonl> <jobs> [n]"""
import subprocess, sys, os, re, json, time, glob
from concurrent.futures import ThreadPoolExecutor
D, OUT, J = os.path.realpath(sys.argv[1]), os.path.realpath(sys.argv[2]), int(sys.argv[3]); N = int(sys.argv[4]) if len(sys.argv) > 4 else None
T = OUT + ".d"; os.makedirs(T, exist_ok=True)
fs = sorted(os.path.relpath(f, D) for f in glob.glob(D + "/tests/**/*Test.php", recursive=True) if "/tests/PHPStan/" not in f)
if N: fs = fs[1::N]
rx = re.compile(r'^(?:\d+ +)?(\w+)\((.*)$'); q = re.compile(r'"((?:[^"\\]|\\.)*)"')
def one(f):
    o = f"{T}/{f.replace('/', '~')}.st"; tmp = f"{T}/{f.replace('/', '~')}.tmp"; os.makedirs(tmp, exist_ok=True); t = time.time()
    try: r = subprocess.run(["strace", "-f", "-qq", "--seccomp-bpf", "-s", "4096", "-y", "-e", "trace=open,openat,openat2,execve", "-e", "signal=none", "-o", o, "php", "-d", "memory_limit=2G", "vendor/bin/phpunit", "--no-progress", "--do-not-cache-result", f], cwd=D, capture_output=True, text=True, timeout=900, env={**os.environ, "TMPDIR": tmp, "COMPOSER_ALLOW_SUPERUSER": "1"}); code = r.returncode
    except subprocess.TimeoutExpired: code = -9
    sec = time.time() - t; opened, looked, listed = set(), set(), set()
    with open(o, errors="replace") as h:
        for l in h:
            if D not in l: 
                # a relative path of a process that stands in the project names it through <dir> of -y
                continue
            m = rx.match(l)
            if not m: continue
            call, rest = m.groups(); s = q.search(rest)
            if not s: continue
            p = s.group(1)
            if not p.startswith("/"):
                b = re.match(r"(?:AT_FDCWD|\d+)<([^>]*)>", rest)
                if not b: continue
                p = b.group(1) + "/" + p
            p = os.path.normpath(p)
            if p != D and not p.startswith(D + "/"): continue
            p = os.path.relpath(p, D); missing = "ENOENT" in l
            if call in ("open", "openat", "openat2"):
                if "O_DIRECTORY" in rest: listed.add(p)
                elif missing: looked.add(p)
                else: opened.add(p)
            elif call == "execve" and not missing: opened.add(p)
            elif call in ("readlink", "readlinkat"): pass
            else: looked.add(p)
    os.remove(o); subprocess.run(["rm", "-rf", tmp])
    nv = lambda s: sorted(x for x in s if not x.startswith("vendor/") and not x.startswith("node_modules/"))
    return dict(test=f, seconds=sec, code=code, opened=nv(opened), looked=nv(looked - opened), listed=nv(listed), vendor=sum(x.startswith("vendor/") for x in opened))
with open(OUT, "a") as h, ThreadPoolExecutor(J) as ex:
    done = {json.loads(l)["test"] for l in open(OUT)} if os.path.getsize(OUT) else set()
    for i, r in enumerate(ex.map(one, [f for f in fs if f not in done])):
        h.write(json.dumps(r) + "\n"); h.flush()
        if False: print(f"{r['test'][:60]:60} {r['seconds']:6.1f}s exit {r['code']} opened {len(r['opened'])} looked {len(r['looked'])} listed {r['listed'][:4]} git {any(x.startswith('.git') for x in r['opened'])}", flush=True)
