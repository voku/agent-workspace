"""For every parallel merge that Git did without a conflict: what GitHub's checks said about the merge commit and, when
one failed there, about both parents. Reads only."""
import subprocess,json,glob,os,sys
from concurrent.futures import ThreadPoolExecutor
D=os.path.dirname(os.path.abspath(__file__))
def runs(repo,sha):
    r=subprocess.run(["gh","api",f"repos/voku/{repo}/commits/{sha}/check-runs?per_page=100","--jq","[.check_runs[]|select(.app.slug==\"github-actions\")|[.name,.conclusion]]"],capture_output=True,text=True)
    if r.returncode: return {"error":r.stderr[:120]}
    d={}
    for n,c in json.loads(r.stdout or "[]"): d.setdefault(n,set()).add(c)
    return {n:sorted(str(x) for x in s) for n,s in d.items()}
def one(m):
    o={k:m[k] for k in ("repo","merge","a","b")}; o["runs"]=runs(m["repo"],m["merge"])
    o["failed"]=[n for n,s in o["runs"].items() if n!="error" and "failure" in s and "success" not in s]
    if o["failed"]: o["a_runs"]=runs(m["repo"],m["a"]); o["b_runs"]=runs(m["repo"],m["b"])
    return o
M=[json.loads(l) for p in sorted(glob.glob(D+"/m-*.jsonl")) for l in open(p)]
M=[m for m in M if m["ahead_a"] and m["ahead_b"] and m["clean"]]
with ThreadPoolExecutor(6) as ex, open(D+"/checks.jsonl","w") as f:
    for o in ex.map(one,M): f.write(json.dumps(o)+"\n")
print(len(M))
