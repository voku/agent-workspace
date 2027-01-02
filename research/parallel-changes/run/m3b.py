"""M3, two cross-checks. 1: a test that fails before a real fix and passes after it must have opened a file that the fix changed.
2: what would a rule by file type alone keep, without any recording?"""
import json, glob, subprocess
W="/tmp/claude-0/s/784279712180/scratchpad/expM"; R="/home/user/agent-workspace/packages/agent-loop"
def g(*a): return subprocess.run(["git","-C",R,*a],capture_output=True,text=True).stdout
T={}
for l in open(W+"/w3/trace.jsonl"): t=json.loads(l); T[t["test"]]=t
ok,miss,n=0,[],0
for f in glob.glob(W+"/w1/res/*.json"):
    r=json.load(open(f))
    if not r.get("red"): continue
    F=r["fix"]; ch={x for x in g("diff","--no-renames","--name-only",F+"^",F).split("\n") if x and not x.startswith("tests/")}
    for tf in r["files"]:
        if tf not in T: continue
        # only when this file holds a test that failed before
        src=g("show",f"{F}:{tf}")
        if not any(f"function {k}(" in src for k in r["red"]): continue
        n+=1; t=T[tf]
        if set(t["opened"])&ch or any(c.startswith(d+"/") for c in ch for d in t["listed"]): ok+=1
        else: miss.append((F[:8],tf,sorted(ch)[:5]))
print("real changes of an outcome, in recorded test files:",n,"| the recording names a changed file:",ok); [print("   not named:",m) for m in miss]
code=lambda F: {x for x in F if not (x.endswith(".md") or x.startswith((".agent-loop/","docs/","todo/",".release/")))}
S=sum(t["seconds"] for t in T.values()); n=k=0
for l in open("/home/user/agent-workspace/research/merge-conflicts/run/m-agent-loop.jsonl"):
    m=json.loads(l)
    if not (m["ahead_a"] and m["ahead_b"] and m["clean"]) or g("log","-1","--format=%as",m["merge"]).strip()<"2026-12-01": continue
    A,B=({x for x in g("diff","--no-renames","--name-only",m["base"],m[s]).split("\n") if x} for s in "ab"); n+=1; k+= not code(A) or not code(B)
print(f"one side changed only Markdown, docs or records: {k} of {n} merges ({100*k/n:.0f} %)")
