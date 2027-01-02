"""The real run time of the recorded test files, without strace. usage: times.py <checkout> <trace.jsonl> <out.json> <jobs>"""
import json, subprocess, sys, time, os, tempfile, shutil
from concurrent.futures import ThreadPoolExecutor
D, T, O, J = os.path.realpath(sys.argv[1]), sys.argv[2], sys.argv[3], int(sys.argv[4])
def one(f):
    tmp = tempfile.mkdtemp(prefix="expM-"); t = time.time()
    r = subprocess.run(["php", "-d", "memory_limit=2G", "vendor/bin/phpunit", "--no-progress", "--do-not-cache-result", f], cwd=D, capture_output=True, env={**os.environ, "TMPDIR": tmp, "COMPOSER_ALLOW_SUPERUSER": "1"})
    s = time.time() - t; shutil.rmtree(tmp, ignore_errors=True); return f, s, r.returncode
with ThreadPoolExecutor(J) as ex: X = list(ex.map(one, [json.loads(l)["test"] for l in open(T)]))
json.dump({f: s for f, s, c in X}, open(O, "w"), indent=0); print(len(X), "test files,", round(sum(s for _, s, _ in X)), "s, not passed:", [f for f, s, c in X if c])
