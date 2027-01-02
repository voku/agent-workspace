"""How long do the jobs of a pull request wait for a runner? The newest successful runs of ci.yml in agent-loop."""
import json, subprocess, datetime as D, statistics as S
from concurrent.futures import ThreadPoolExecutor
def api(p): return json.loads(subprocess.run(["gh","api",p],capture_output=True,text=True).stdout or "{}")
t=lambda s: D.datetime.fromisoformat(s.replace("Z","+00:00")).timestamp()
runs=[r for p in (1,2) for r in api(f"repos/voku/agent-loop/actions/workflows/ci.yml/runs?event=pull_request&status=success&per_page=50&page={p}").get("workflow_runs",[]) if r["run_attempt"]==1]
def one(r):
    j=[x for x in api(f"repos/voku/agent-loop/actions/runs/{r['id']}/jobs?per_page=100").get("jobs",[]) if x["conclusion"]=="success"]
    w=sorted(t(x["started_at"])-t(x["created_at"]) for x in j); return r["created_at"],w[len(w)//2],w[-1],max(t(x["completed_at"]) for x in j)-min(t(x["created_at"]) for x in j),max(t(x["completed_at"])-t(x["started_at"]) for x in j)
with ThreadPoolExecutor(8) as ex: X=sorted(ex.map(one,runs))
print(len(X),"runs from",X[0][0],"to",X[-1][0]); print("seconds            median  mean   longest")
for i,n in ((1,"middle job waits"),(2,"last job waits"),(3,"whole run"),(4,"longest job")): v=[x[i] for x in X]; print(f"{n:18} {S.median(v):6.0f} {S.mean(v):6.0f} {max(v):6.0f}")
