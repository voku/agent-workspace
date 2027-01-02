"""M2 (would a warning be raised) and M5 (did a merge lose something) over all merges with work on both sides.
M5 looks at what one side added, and at the end at methods that were in
the base: the merge lacks one although neither side removed it."""
import subprocess, json, glob, os, sys, threading, queue, re
from collections import Counter
W="/tmp/claude-0/s/784279712180/scratchpad/expM"; P="/home/user/agent-workspace/packages/"; L="/home/user/agent-workspace/research/merge-conflicts/run/"
def g(repo,*a,inp=None): return subprocess.run(["git","-C",repo,*a],capture_output=True,input=inp).stdout
merges=[]
for f in sorted(glob.glob(L+"m-*.jsonl")):
    for l in open(f):
        m=json.loads(l)
        if m["ahead_a"] and m["ahead_b"]: merges.append(m)
def path(m): return "/home/user/agent-workspace" if m["repo"]=="agent-workspace" else P+m["repo"]
def diff(repo,a,b):
    o=g(repo,"diff","--raw","--no-renames","--abbrev=40",a,b,"--","*.php").decode(errors="replace"); r={}
    for l in o.strip().split("\n"):
        if l: h,p=l.split("\t",1); s=h.split(); r[p]=(s[2],s[3])
    return r
jobs={}; rows=[]
for m in merges:
    R=path(m); A=diff(R,m["base"],m["a"]); B=diff(R,m["base"],m["b"]); M=diff(R,m["base"],m["merge"])
    rows.append((m,A,B,M))
    for D in (A,B,M):
        for o,n in D.values():
            for s in (o,n):
                if set(s)!={"0"}: jobs[s]=R
print(len(merges),"merges,",len(jobs),"versions of PHP files",flush=True)
blobs={}
byrepo={}
for s,R in jobs.items(): byrepo.setdefault(R,[]).append(s)
data=[]
for R,ss in byrepo.items():
    o=g(R,"cat-file","--batch",inp=("\n".join(ss)+"\n").encode()); i=0
    for s in ss:
        j=o.index(b"\n",i); n=int(o[i:j].split()[2]); data.append((s,o[j+1:j+1+n])); i=j+1+n+1
inp=b"".join(s.encode()+b"\n"+str(len(c)).encode()+b"\n"+c for s,c in data)
out=subprocess.run(["php","-d","memory_limit=2G",W+"/names.php"],input=inp,capture_output=True); 
if out.stderr: print(out.stderr.decode()[:600])
D={"0"*40:{}}; err=0
for l in out.stdout.decode().split("\n"):
    if l: r=json.loads(l); D[r["id"]]=r["d"] or {}; err+="err" in r
print("not parsed",err,flush=True)
def decl(d,side):
    r={}
    for p,v in d.items():
        for k,x in D[v[side]].items(): r[(p,k)]=x
    return r
res=[]
for m,A,B,M in rows:
    src=lambda d:{p:v for p,v in d.items() if p.startswith("src/")}
    a0,a1,b0,b1=decl(A,0),decl(A,1),decl(B,0),decl(B,1)
    def changed(x0,x1): return {k for k in set(x0)|set(x1) if x0.get(k,[None])[0]!=x1.get(k,[None])[0]}
    ca,cb=changed(a0,a1),changed(b0,b1); csa={k for k in ca if k[0].startswith("src/")}; csb={k for k in cb if k[0].startswith("src/")}
    def names(x0,x1,c): return {n for k in c for v in (x0.get(k),x1.get(k)) if v for n in v[1]}
    def reads(x1,c): return {n for k in c if k in x1 for n in x1[k][2]}
    wa,wb=names(a0,a1,csa),names(b0,b1,csb); ra,rb=reads(a1,ca),reads(b1,cb)
    # M5: has a parent something that the merge lacks, which the other side did not remove?
    m0,m1=decl(M,0),decl(M,1); lost=[]
    def inmerge(k):
        p=k[0]
        if p in M: return k in m1
        return None   # file as in the base
    for X0,X1,Y0,Y1,cx,cy,side in ((a0,a1,b0,b1,ca,cb,"first"),(b0,b1,a0,a1,cb,ca,"second")):
        for k in cx:
            if not k[1].startswith("m:"): continue
            if k in X1 and k not in X0:      # added by this side
                there = k in m1 if k[0] in M else False
                if not there:
                    # moved to another file or class with the same name?
                    nm=k[1].split("::")[1]; moved=any(q[1].split("::")[-1]==nm for q in m1 if q[1].startswith("m:"))
                    lost.append([side,k[0],k[1],"moved" if moved else "gone"])
    lost2=[]
    for k in m0:
        if k[1].startswith("m:") and k not in m1 and (k[0] not in A or k in a1) and (k[0] not in B or k in b1):
            nm=k[1].split("::")[1]; moved=any(q[1].split("::")[-1]==nm for q in m1 if q[1].startswith("m:"))
            lost2.append([k[0],k[1],"moved" if moved else "gone",k in ca or k in cb])
    res.append(dict(lost2=lost2,repo=m["repo"],merge=m["merge"],clean=m["clean"],src=bool(csa and csb),samefile=bool(set(src(A))&set(src(B))),same=sorted(k[1] for k in csa&csb)[:5],
        names=sorted((wa&rb)|(wb&ra)|(wa&wb))[:12],direct=sorted((wa&rb)|(wb&ra))[:12],changed=(len(csa),len(csb)),lost=lost))
json.dump(res,open(W+"/log/m25.json","w"))
c=[r for r in res if r["clean"]]; s=[r for r in c if r["src"]]
print("clean merges",len(c),"| declarations in src changed on both sides",len(s))
for t,q in (("same file in src",lambda r:r["samefile"]),("same method, constant or property",lambda r:bool(r["same"])),("one side names what the other changed",lambda r:bool(r["direct"])),("any of the last two",lambda r:bool(r["names"]))):
    print(f"  {t}: {sum(map(q,s))} ({100*sum(map(q,s))/max(1,len(s)):.0f} % of these, {100*sum(map(q,s))/len(c):.0f} % of all clean merges)")
for cl in (True,False):
    l=[r for r in res if r["clean"]==cl and any(x[3]=="gone" for x in r["lost"])]; print("lost,","clean" if cl else "conflict",len(l))
    for r in l: print("  ",r["repo"],r["merge"][:8],len([x for x in r["lost"] if x[3]=="gone"]),[x[2].split("\\")[-1] for x in r["lost"] if x[3]=="gone"][:3])

print("in the base, removed by neither side, not in the merge:")
for r in res:
    l=[x for x in r["lost2"] if x[2]=="gone"]
    if l: print("  ",r["repo"],r["merge"][:8],"clean" if r["clean"] else "conflict",len(l),"of these changed by a side",sum(x[3] for x in l),[x[1].split("\\")[-1] for x in l][:4])
