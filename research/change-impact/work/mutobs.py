"""Plant one fault, run the tests that execute it, and record every method whose outcome changes for the same input. Then: is it in A / direct / B / C / D?"""
import json,os,sys,random,shutil,subprocess,pickle,time
S=sys.argv[1]; os.environ['ABS']=S; sys.path.insert(0,S+'/work'); import trace_ab as tr, sets as st
from multiprocessing.pool import ThreadPool
from collections import defaultdict,deque
AB=st.AB; r=st.P[0][1]; V=S+'/dl/voku/agent-map/vendor'; SITE=f'{AB}/sites/{r}.json'; O=AB+'/mut'; os.makedirs(O,exist_ok=True); cost={l.split()[2]:int(l.split()[1])/1000 for l in open(AB+'/head-tests.txt')}
def base():
    f=O+'/base.pkl'
    if os.path.exists(f): return pickle.load(open(f,'rb'))
    fs=sorted((f for f in cost if cost[f]<2.5 and 'SelfDogfood' not in f),key=lambda f:-cost[f])
    def go(k): d=tr.tree(r,r,f'mb{k}'); a=tr.run(d,fs[k::4])[0]; b=tr.run(d,fs[k::4])[0]; shutil.rmtree(d); return a,b
    A={}; noisy=set()
    for a,b in ThreadPool(4).map(go,range(4)): A.update(a); noisy|={k[1] for k in a if k in b and a[k][0]!=b[k][0]}
    pickle.dump((A,noisy),open(f,'wb')); return A,noisy
def one(a):
    i,m=a; o=f'{O}/{i}.json'
    prev=json.load(open(o)) if os.path.exists(o) else None
    if prev and prev.get('v')==2: return
    d=f'{O}/t{i}'; shutil.rmtree(d,ignore_errors=True); g=json.loads(subprocess.run(['php','mutate.php',V,f'{AB}/rev/{r}',d+'/m',str(1000+i),'1',m],capture_output=True,text=True,cwd=S+'/work').stdout or '{}')
    if not g: shutil.rmtree(d,ignore_errors=True); return
    p=st.graph(r)['methods'][m]['path']; x=open(f'{AB}/rev/{r}/{p}','rb').read(); y=open(f'{d}/m/{p}','rb').read(); a0=0
    while a0<min(len(x),len(y)) and x[a0]==y[a0]: a0+=1
    e=len(x); dl=len(y)-len(x); mine={k for k,v in st.graph(r)['methods'].items() if v['path']==p}; mv=lambda q: q if q is None or q<a0 else q+dl
    q=json.load(open(SITE)); json.dump([[k,s,t,mv(b),mv(c),z] if s in mine else [k,s,t,b,c,z] for k,s,t,b,c,z in q],open(d+'/s.json','w')); hit={}
    for fl in ('','rm','rmvw','rmvwxfc'):
        z=subprocess.run(['php',S+'/work/flow.php',V,f'{AB}/rev/{r}',d+'/m',SITE,d+'/s.json'],capture_output=True,text=True,env={**os.environ,'FLOW':fl})
        try: w=json.loads(z.stdout); hit['D_'+(fl or 'full')]=sorted(set(w['old']['hit'] or {})|set(w['new']['hit'] or {}))
        except Exception: hit['D_'+(fl or 'full')]=None
    if prev: prev['hit']=hit; prev['v']=2; json.dump(prev,open(o,'w')); shutil.rmtree(d); return
    A,noisy=BASE; files=sorted({k[0].split('|')[0] for k in BY[m]},key=lambda f:cost[f]); b=0; sel=[]
    for f in files:
        if b+cost[f]<=7 or not sel: sel.append(f); b+=cost[f]
    t=tr.tree(r,r,f'mt{i}'); shutil.copy(f'{d}/m/{p}',f'{t}/{p}'); tmp=f'{d}/one'; os.makedirs(tmp+'/src/'+os.path.dirname(p)[4:],exist_ok=True); shutil.copy(f'{d}/m/{p}',f'{tmp}/{p}'); subprocess.run(['php',S+'/work/instrument.php',V,tmp],capture_output=True); shutil.copy(f'{tmp}/{p}',f'{t}/{p}')
    R,res=tr.run(t,sel,60); df={k for k in R if k in A and k[1] not in noisy and not R[k][0]&A[k][0]}; src={m}; E={m} if any(k[1]==m for k in df) else set()
    while True:
        n={k[1] for k in df if k[1] not in E and (A[k][1]|R[k][1])&(E|{m})}
        if not n: break
        E|=n
    json.dump(dict(v=2,m=m,fault=g[m],hit=hit,E=sorted(E),hidden=sorted({k[1] for k in df}-E),killed=sum(v=='bad' for v in res.values()),tests=len(res),ran=sorted({k[1] for k in R})),open(o,'w')); shutil.rmtree(t); shutil.rmtree(d)
if __name__=='__main__':
    BASE=base(); BY=defaultdict(set); [BY[k[1]].add(k) for k in BASE[0]]; rev=st.callers(r,r); own=st.graph(r)['methods']
    def up(m):
        s={m}; q=[m]
        while q:
            for y in rev[q.pop()]:
                if y in own and y not in s: s.add(y); q.append(y)
        return s
    random.seed(7); L=[m for m in sorted(BY) if m in own and len(up(m))>=4 and not m.endswith('__construct')]; random.shuffle(L); print(len(L),'candidates'); ThreadPool(int(sys.argv[2])).map(one,list(enumerate(L[:int(sys.argv[3])])),chunksize=1); print(len([f for f in os.listdir(O) if f.endswith('.json')]),'mutants')
