"""Parallel merges and conflicts per month of the merge commit. usage: python3 -I by_month.py <folder with m-*.jsonl and c-*.jsonl>"""
import json,glob,sys,subprocess,collections,os
W="/home/user/agent-workspace"; T=collections.defaultdict(collections.Counter); d=sys.argv[1]
for p in sorted(glob.glob(d+"/c-*.jsonl")):
    n=os.path.basename(p)[2:-6]; root=W if n=="agent-workspace" else f"{W}/packages/{n}"; R=[json.loads(l) for l in open(p)]
    if not R: continue
    out=subprocess.run(["git","-C",root,"show","-s","--format=%H %cs",*[r["merge"] for r in R]],capture_output=True,text=True,check=True).stdout.split("\n")
    day=dict(x.split() for x in out if x)
    for r in R:
        c=T[day[r["merge"]][:7]]; c["parallel"]+=1; conf=[f for f in r["files"] if f["git_conflict"]]
        if not r["clean"]:
            c["conflict"]+=1
            if all(f["kind"]=="changelog" for f in conf): c["only changelog"]+=1
        elif any(f["kind"]=="changelog" and f["git"]=="other" for f in r["files"]): c["clean, changelog committed differently"]+=1
for m in sorted(T): print(m,dict(T[m]))
