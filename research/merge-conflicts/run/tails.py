import json,subprocess,re,sys
from concurrent.futures import ThreadPoolExecutor
def api(*a):
    r=subprocess.run(["gh","api",*a],capture_output=True,text=True,errors="replace"); return r.stdout if r.returncode==0 else ""
W=[x.split() for x in sys.argv[1:]]
def one(w):
    repo,m,name=w[0],w[1]," ".join(w[2:])
    l=[x for x in api(f"repos/voku/{repo}/commits/{m}/check-runs?per_page=100","--jq",".check_runs[]|select(.conclusion==\"failure\")|[.id,.name]|@tsv").split("\n") if x and name in x]
    if not l: return repo,m,name,["?"]
    log=re.sub(r"\x1b\[[0-9;]*m","",api(f"repos/voku/{repo}/actions/jobs/{l[0].split(chr(9))[0]}/logs"))
    L=[re.sub(r"^\S+Z ","",x)[:210] for x in log.split("\n")]
    i=next((k for k,x in enumerate(L) if x.startswith("##[error]Process completed")),len(L))
    return repo,m,name,[x for x in L[max(0,i-9):i] if x.strip()]
with ThreadPoolExecutor(6) as ex:
    for r in ex.map(one,W): print("\n==",*r[:3]); [print("   ",x) for x in r[3]]
