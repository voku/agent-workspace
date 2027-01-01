"""Each clean merge with a failed check: what the same check said on both parents. Reads checks.jsonl only."""
import json,os,collections,subprocess
D=os.path.dirname(os.path.abspath(__file__)); C=collections.Counter(); known=0; rows=[]
for l in open(D+"/checks.jsonl"):
    r=json.loads(l)
    if "error" in r["runs"] or not r["runs"]: C["no checks known"]+=1; continue
    C["checks known"]+=1
    if not r["failed"]: continue
    C["failed a check"]+=1
    s=[]
    for n in r["failed"]:
        a,b=r["a_runs"].get(n,[]),r["b_runs"].get(n,[])
        s.append("already on a parent" if "failure" in a+b else "passed on both parents" if "success" in a and "success" in b else "not known for a parent")
    k=next(x for x in ("passed on both parents","not known for a parent","already on a parent") if x in s)
    C["  "+k]+=1; rows.append((r["repo"],r["merge"][:10],k,[f"{n}: {x}" for n,x in zip(r["failed"],s)]))
for k,v in C.items(): print(v,k)
for r in rows: print(*r[:3],"|"," ; ".join(r[3])[:330])
