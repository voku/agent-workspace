"""What if the boundary is decided by recorded inputs instead of by proof? Half of the test files decide where to stop, the other half says whether that was right."""
import json,os,sys,io,contextlib,random
S=sys.argv[1]; sys.path.insert(0,S+'/work')
with contextlib.redirect_stdout(io.StringIO()): import score2 as z
from collections import deque,Counter
def walk(c,r,o,files):
    rev=z.t.st.callers({c:p for p,c in z.t.P}[c],c); seen={}
    def v(m):
        q=[x for f,x in o['byfile'].get(m,{}).items() if f in files]; n=sum(x[0] for x in q); d=sum(x[1] for x in q); return 'unknown' if not n else 'differs' if d else 'same'
    insp=set(r['M']|r['readers']); st=Counter(); q=deque(insp); done=set(insp)
    while q:
        m=q.popleft(); w=v(m); st[w]+=1
        if w=='same': continue
        insp.add(m)
        for y in rev[m]:
            if y in r['both'] and y not in done: done.add(y); q.append(y)
    return insp,st
tA=sum(len(z.U[c]['A_f']) for c in z.O); full=0; st=Counter()
for c,o in z.O.items(): i,s=walk(c,z.U[c],o,set(o['tests'])-z.SELF); full+=len(i); st+=s
print('A on these commits',tA,'| stop where all recorded inputs give the same outcome:',full,f'{full/tA-1:+.1%}',dict(st))
R=[]
for seed in range(20):
    random.seed(seed); n=t=ms=0
    for c,o in z.O.items():
        fs=[f for f in o['tests'] if f not in z.SELF]; random.shuffle(fs); a=set(fs[::2]); b=set(fs[1::2]); r=z.U[c]; i,_=walk(c,r,o,a); n+=len(i); E={m for m in z.EX[c]-r['M'] if any(x[1] for f,x in o['byfile'].get(m,{}).items() if f in b)}; t+=len(E); ms+=len(E-i)
    R.append((n/tA-1,ms/max(1,t),t))
print('20 random halves: size vs A',f'{sum(x[0] for x in R)/20:+.1%}','| missed changed outcomes',f'{sum(x[1] for x in R)/20:.0%}',f'(from {min(x[1] for x in R):.0%} to {max(x[1] for x in R):.0%}; about {sum(x[2] for x in R)//20} per half)')
