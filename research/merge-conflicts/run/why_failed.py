"""The reason each of the 18 clean merges failed: last error lines of the failed job."""
import json,subprocess,re,os
from concurrent.futures import ThreadPoolExecutor
D=os.path.dirname(os.path.abspath(__file__))
def api(*a):
    r=subprocess.run(["gh","api",*a],capture_output=True,text=True,errors="replace"); return r.stdout if r.returncode==0 else ""
ok=lambda runs,n:"success" in runs.get(n,[])
H=[]
for l in open(D+"/checks.jsonl"):
    r=json.loads(l)
    if r["failed"] and not all("failure" in r["a_runs"].get(n,[])+r["b_runs"].get(n,[]) for n in r["failed"]): H.append(r)
def one(r):
    out=[]
    for l in api(f"repos/voku/{r['repo']}/commits/{r['merge']}/check-runs?per_page=100","--jq",".check_runs[]|select(.conclusion==\"failure\")|[.id,.name,.completed_at]|@tsv").split("\n"):
        if not l: continue
        i,n,t=l.split("\t")
        if n not in r["failed"]: continue
        log=re.sub(r"\x1b\[[0-9;]*m","",api(f"repos/voku/{r['repo']}/actions/jobs/{i}/logs"))
        L=[re.sub(r"^\S+Z ","",x) for x in log.split("\n")]
        err=[x[:230] for x in L if re.search(r"##\[error\]|^FAIL|Fatal|Error:|FAILED|failed:|✗|not ok|✘|^\s+\d+\)|BLOCK|mismatch",x)][:7]
        ann=api(f"repos/voku/{r['repo']}/check-runs/{i}/annotations","--jq",".[]|.message[0:160]").split("\n")[:3] if not err else []
        out.append((n,t,err or ann)); break
    return r["repo"],r["merge"][:10],out
with ThreadPoolExecutor(6) as ex:
    for repo,m,o in ex.map(one,H):
        print(f"\n== {repo} {m}")
        for n,t,e in o: print("  ",n,t); [print("      ",x) for x in e]
