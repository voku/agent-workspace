"""Run the parent's tests on parent src and child src (both instrumented); report methods whose outcome differs for the same input."""
import os,sys,json,shutil,time
S=sys.argv[1]; os.environ['ABS']=S; sys.path.insert(0,S+'/work'); import trace_ab as tr, sets as st
from multiprocessing.pool import ThreadPool
from collections import deque
AB=S+'/ab'; P=st.P; BUDGET=float(sys.argv[3]); cost={l.split()[2]:int(l.split()[1])/1000 for l in open(AB+'/head-tests.txt')}; os.makedirs(AB+'/obs',exist_ok=True)
def pick(p,ch,rev):
    dist={m:0 for m in ch}; q=deque(ch)
    while q:
        m=q.popleft()
        for y in rev[m]:
            if y not in dist: dist[y]=dist[m]+1; q.append(y)
    cl={}
    for m,d in dist.items():
        if m.startswith('method:'): c=m[7:].rsplit('::',1)[0].split('\\')[-1]; cl[c]=min(d,cl.get(c,99))
    out=[]; root=f'{AB}/rev/{p}/tests'
    import subprocess,re
    for f in subprocess.run(['git','-C',tr.GIT,'ls-tree','-r','--name-only',p,'tests'],capture_output=True,text=True).stdout.split():
        if not f.endswith('Test.php'): continue
        w=set(re.findall(r'\w+',subprocess.run(['git','-C',tr.GIT,'show',f'{p}:{f}'],capture_output=True,text=True).stdout)); d=min([cl[x] for x in w if x in cl]+([6] if 'proc_open' in w or 'Process' in w else []),default=99)
        if d<99: out.append((d,cost.get(f,1.5),f))
    b=0; sel=[]
    for d,t,f in sorted(out,key=lambda x:(x[0],x[1])):
        if b+t<=BUDGET or not sel: sel.append(f); b+=t
    return sel,len(out)
def one(pc):
    p,c=pc; o=f'{AB}/obs/{c}.json'
    if os.path.exists(o) or not os.path.exists(f'{AB}/eq/{c}.json'): return
    s=st.sets(p,c)
    if not s['changed'] and not s['C']: return
    t0=time.time(); sel,n=pick(p,s['changed'] or s['C'],st.callers(p,c)); a=b=None
    try:
        a=tr.tree(p,p,'o'+c[:6]); b=tr.tree(c,p,'n'+c[:6]); ra,sa=tr.run(a,sel); rb,sb=tr.run(b,sel); both=set(ra)&set(rb); df={k for k in both if not ra[k][0]&rb[k][0]}
        if df: r2,_=tr.run(a,sorted({k[0].split('|')[0] for k in df})); noisy={k for k in df if k in r2 and r2[k][0]!=ra[k][0]}; nm={k[1] for k in noisy}; df-={k for k in df if k[1] in nm}
        else: noisy=set()
        seen={}; [seen.__setitem__(k[1],seen.get(k[1],0)+1) for k in both]; O={k[1] for k in df}; mo,mn=set(st.graph(p)['methods']),set(st.graph(c)['methods']); src=O|s['changed']|(mo^mn)
        bf={}
        for k in both:
            if k[1] in O or k[1] in s['A']: q=bf.setdefault(k[1],{}).setdefault(k[0].split('|')[0],[0,0]); q[0]+=1; q[1]+=k in df
        expl={k[1] for k in df if k[1] in s['changed'] or (ra[k][1]|rb[k][1])&src}
        json.dump(dict(commit=c,tests=sel,candidates=n,seen=seen,diff=sorted(O),explained=sorted(expl),noisy=sorted({k[1] for k in noisy}),broken=[k for k in sa if sa[k]=='pass' and sb.get(k)!='pass'],old_bad=sum(v!='pass' and v!='skip' for v in sa.values()),n_tests=len(sa),kids={m:sorted(set().union(*[ra[k][1]|rb[k][1] for k in df if k[1]==m])&src) for m in O},byfile=bf,ndiff={m:sum(k[1]==m for k in df) for m in O},sec=time.time()-t0),open(o,'w'))
    except Exception as e: print('ERR',c[:8],repr(e)[:300],flush=True)
    finally: [shutil.rmtree(x,ignore_errors=True) for x in(a,b) if x]
if __name__=='__main__':
    L=P if len(sys.argv)<5 else [P[int(i)] for i in sys.argv[4].split(',')]; ThreadPool(int(sys.argv[2])).map(one,L,chunksize=1); print(len(os.listdir(AB+'/obs')),'observed')
