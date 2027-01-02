"""M3: over the real merges of agent-loop, how much of the test time could be kept?
A result of side B stays valid when nothing that A changed was read by the test; one of side A the other way round."""
import json, subprocess, collections, os
STRICT=os.environ.get("STRICT")=="1"   # a file that a test looked for and did not find counts as read too
W="/tmp/claude-0/s/784279712180/scratchpad/expM"; R="/home/user/agent-workspace/packages/agent-loop"
def g(*a): return subprocess.run(["git","-C",R,*a],capture_output=True,text=True).stdout
T=[json.loads(l) for l in open(W+"/w3/trace.jsonl")]
if os.environ.get("TIMES"):   # real run times in place of those under strace
    Z=json.load(open(os.environ["TIMES"]))
    for t in T: t["seconds"]=Z[t["test"]]
EVERY={"composer.lock","composer.json","phpunit.xml","package-lock.json"}   # decide about the installed packages or the whole run
for t in T: t["r"]={x for x in t["opened"]+(t["looked"] if STRICT else []) if not x.startswith(".git/")}; t["git"]=any(x.startswith(".git/") or x==".git" for x in t["opened"]); t["dirs"]=[d for d in t["listed"] if d not in (".",)]
S=sum(t["seconds"] for t in T); bad=[t["test"] for t in T if t["code"]]
import statistics as st
print(len(T),"test files,",round(S),"s; not passed here:",len(bad),bad[:4]); print("files of the project that one test file opens: median",st.median(len(t["r"]) for t in T),"max",max(len(t["r"]) for t in T)); print("tests that read the Git data of the project itself:",sum(t["git"] for t in T),"| that list a directory of it:",sum(bool(t["dirs"]) for t in T))
def hit(t,F):
    return t["git"] or bool(F&EVERY) or bool(t["r"]&F) or any(f.startswith(d+"/") for d in t["dirs"] for f in F)
rows=[]
for l in open("/home/user/agent-workspace/research/merge-conflicts/run/m-agent-loop.jsonl"):
    m=json.loads(l)
    if not (m["ahead_a"] and m["ahead_b"] and m["clean"]): continue
    d=g("log","-1","--format=%as",m["merge"]).strip()
    if d<"2026-12-01": continue
    FA={x for x in g("diff","--no-renames","--name-only",m["base"],m["a"]).split("\n") if x}; FB={x for x in g("diff","--no-renames","--name-only",m["base"],m["b"]).split("\n") if x}
    a=sum(t["seconds"] for t in T if hit(t,FA)); b=sum(t["seconds"] for t in T if hit(t,FB)); both=sum(t["seconds"] for t in T if hit(t,FA) and hit(t,FB))
    rows.append((a/S,b/S,both/S,len(FA),len(FB),bool((FA|FB)&EVERY)))
n=len(rows); av=lambda i:100*sum(r[i] for r in rows)/n
print(n,"merges without a conflict since 2026-12-01, both sides with work")
print(f"to run again, average share of the test time: only the results of the branch are known {av(0):.0f} % | of main {av(1):.0f} % | of both {av(2):.0f} %")
print("median of both:",round(100*st.median(r[2] for r in rows)),"% | nothing to run:",sum(r[2]==0 for r in rows),"| everything:",sum(r[2]>0.99 for r in rows),"| a lock file or phpunit.xml changed:",sum(r[5] for r in rows))
