import json, subprocess, datetime as D
from concurrent.futures import ThreadPoolExecutor
R="/home/user/agent-workspace/packages/agent-loop"
def api(p): return json.loads(subprocess.run(["gh","api",p],capture_output=True,text=True).stdout or "{}")
def g(*a): return subprocess.run(["git","-C",R,*a],capture_output=True,text=True).stdout.strip()
t=lambda s: D.datetime.fromisoformat(s.replace("Z","+00:00")).timestamp()
def cost(r):
    j=api(f"repos/voku/agent-loop/actions/runs/{r['id']}/jobs?per_page=100").get("jobs",[])
    return sum(max(0,t(x["completed_at"])-t(x["started_at"])) for x in j if x.get("completed_at") and x.get("started_at") and x["conclusion"]!="skipped")/60
def sha(s):
    rs=api(f"repos/voku/agent-loop/actions/runs?head_sha={s}&per_page=100").get("workflow_runs",[]); return [r for r in rs]
days=["2026-12-29","2026-12-30","2026-12-31","2027-01-01"]
tot={}
for d in days:
    for e,q in (("pr","event=pull_request"),("main","event=push&branch=main")):
        tot[d,e]=api(f"repos/voku/agent-loop/actions/runs?created={d}&{q}&per_page=1").get("total_count")
    print(d,"runs for pull requests",tot[d,"pr"],"| runs on main",tot[d,"main"],flush=True)
ms=[l.split() for l in g("log","--first-parent","--merges","--since=2026-12-29T00:00","--until=2027-01-02T00:00","--format=%H %P %T","origin/main").split("\n")]
sm=[m for m in ms if g("rev-parse",m[2]+"^{tree}")==m[3]]; print(len(ms),"merges in these days,",len(sm),"with the tree of the branch")
pick=[m for m in sm][::max(1,len(sm)//8)][:8]
def both(m):
    a=[r for r in sha(m[0]) if r["event"]=="push"]; b=[r for r in sha(m[2]) if r["event"]=="pull_request"]
    return sum(map(cost,a)),len(a),sum(map(cost,b)),len(b), any(r["name"]=="CI" and r["conclusion"]=="success" for r in b)
with ThreadPoolExecutor(8) as ex: X=list(ex.map(both,pick))
for m,x in zip(pick,X): print(m[0][:8],"main: %.0f min in %d runs | last head of the branch: %.0f min in %d runs, CI passed there: %s"%x)
ma=sum(x[0] for x in X)/len(X); mr=sum(x[1] for x in X)/len(X); pa=sum(x[2] for x in X)/max(1,sum(x[3] for x in X))
P=sum(tot[d,"pr"] for d in days)*pa; A=len(ms)*ma; print(f"per merge on main {ma:.0f} min; per run of a pull request {pa:.1f} min; estimate for the four days: pull requests {P:.0f} min, main {A:.0f} min, of these with a tested tree {len(sm)*ma:.0f} min = {100*len(sm)*ma/(P+A):.0f} % of all")
