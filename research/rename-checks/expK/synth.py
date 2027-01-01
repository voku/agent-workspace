# synth.py <dir>: the machine searches for a rule "accept this rename", an OR of ANDs of simple facts
# The facts are put together from the building blocks in facts() (kinds of types, kinds of declarations, relations), the rule is found greedily:
# it takes the fact that separates best until a case has no wrong rename left in the programs it learns from. Needs numpy 2. <dir> is the one of examples.php.
import json,sys,time,itertools
import numpy as np
S=sys.argv[1]+'/'
M=5
def load(f):
    K={'interface':0,'trait':1,'class':2}; Q={'abs':0,'con':1,'prot':2,'priv':3}
    rows=[json.loads(l) for l in open(S+f)]; N=len(rows)
    kind=np.full((N,M),-1,np.int8); form=np.full((N,M),-1,np.int8); F=np.zeros((N,M),bool); ac=np.zeros((N,M),bool)
    E={e:np.zeros((N,M,M),bool) for e in('par','use','imp')}
    ns=[]; y=np.zeros(N,bool); now=np.zeros(N,bool); T=np.zeros(N,bool); G=np.zeros(N,bool); GP=np.zeros(N,bool)
    for i,(p,m,fam,v,a,t,g,gv) in enumerate(rows):
        ix={x:j for j,x in enumerate(m)}; ns.append(p); y[i]=v=='P'; now[i]=a; T[i]=t; G[i]=g; GP[i]=gv=='P'
        for x,d in m.items():
            j=ix[x]; kind[i,j]=K[d['k']]; form[i,j]=Q[d['m']['m']] if d['m'] else 4; ac[i,j]=bool(d.get('abs')); F[i,j]=x in fam
            if d.get('par'): E['par'][i,j,ix[d['par']]]=1
            for z in d.get('use') or []: E['use'][i,j,ix[z]]=1
            for z in (d.get('imp') or [])+(d.get('ext') or []): E['imp'][i,j,ix[z]]=1
    return dict(ns=np.array(ns),y=y,now=now,T=T,G=G,GP=GP,kind=kind,form=form,ac=ac,F=F,E=E,N=N)
def clos(A):
    R=A.copy()
    for _ in range(M): R=R|np.einsum('nij,njk->nik',R.astype(np.uint8),A.astype(np.uint8)).astype(bool)
    return R
def facts(d):
    par,use,imp=d['E']['par'],d['E']['use'],d['E']['imp']; t=lambda a:a.transpose(0,2,1); al=par|use|imp; up=clos(al); I=np.broadcast_to(np.eye(M,dtype=bool),up.shape)
    below=t(up)|I; mates=np.einsum('nij,nkj->nik',(below&(d['kind']==2)[:,None,:]).astype(np.uint8),below.astype(np.uint8)).astype(bool)&~I
    rel={'itself':I,'parent':clos(par),'child':t(clos(par)),'above':up,'below':t(up),'uses':use,'used by':t(use),'uses any':clos(use),'used by any':t(clos(use)),'contract':clos(imp),'implementer':t(clos(imp)),'shares an object':mates}
    k,f,F=d['kind'],d['form'],d['F']; real=k>=0
    A={'a renamed':real,'a renamed interface':k==0,'a renamed trait':k==1,'a renamed class':k==2,'a renamed abstract':f==0,'a renamed public':f==1,'a renamed protected':f==2,'a renamed private':f==3,'a renamed trait, not abstract':(k==1)&(f>0),'a renamed class, not abstract':(k==2)&(f>0)}
    has=(f>=0)&(f<4); B={}
    for wn,w in (('renamed ',F),('not renamed ',~F),('',real)):
        for kn,kk in (('interface',k==0),('trait',k==1),('class',k==2),('type',real)):
            for fn,ff in (('with the method',has),('without it',f==4),('abstract m',f==0),('public m',f==1),('protected m',f==2),('private m',f==3),('with a body',has&(f>0))): B[wn+kn+' '+fn]=w&kk&ff
        B[wn+'abstract class']=w&d['ac']
    for rn,R in rel.items():
        for an,a in A.items():
            U=(R&(F&a)[:,:,None]).any(1)
            for bn,b in B.items(): yield f'{an} -[{rn}]-> {bn}',(U&b).any(1)
def table(d,names=None):
    cols,nm,seen=[],[],set(); want=None if names is None else set(names)
    for n,c in facts(d):
        if want is not None:
            if n in want: cols.append(c); nm.append(n)
            continue
        if c.all() or not c.any(): continue
        p=np.packbits(c).tobytes(); q=np.packbits(~c).tobytes()
        if p in seen or q in seen: continue
        seen.add(p); cols.append(c); nm.append(n)
    return np.array(cols),nm
cnt=lambda P,m: np.bitwise_count(P&m).sum(1,dtype=np.int64)
def learn(X,y,minpos=3,maxlen=10):
    P=np.packbits(np.concatenate([X,~X]),axis=1); pos=np.packbits(y); neg=np.packbits(~y); left=pos.copy(); rules=[]
    while True:
        cov=np.packbits(np.ones(len(y),bool)); r=[]
        while len(r)<maxlen:
            p0=int(np.bitwise_count(cov&left).sum()); n0=int(np.bitwise_count(cov&neg).sum())
            if n0==0 or p0==0: break
            p=cnt(P,cov&left); n=cnt(P,cov&neg); g=np.where(p>0,p*(np.log2(np.maximum(p,1)/np.maximum(p+n,1))-np.log2(p0/(p0+n0))),-1); b=int(g.argmax())
            if g[b]<=1e-9: break
            r.append(b); cov=cov&P[b]
        if int(np.bitwise_count(cov&neg).sum())>0 or int(np.bitwise_count(cov&left).sum())<minpos: break
        rules.append(r); left=left&~cov
    return rules
def apply(rules,X):
    L=np.concatenate([X,~X]); o=np.zeros(X.shape[1],bool)
    for r in rules: o|=L[r].all(0)
    return o
def rep(n,a,d,m=None):
    m=np.ones(d['N'],bool) if m is None else m; y=d['y'][m]; a=a[m]; print(f"  {n:34s} accepts {int((a&y).sum()):6d} of {int(y.sum()):6d} safe ones ({100*(a&y).sum()/y.sum():5.1f} %), wrong {int((a&~y).sum()):5d}",flush=True)
if __name__=='__main__':
    t=time.time(); d4,d5=load('ex4.jsonl'),load('ex5.jsonl'); X4,nm=table(d4); X5,n5=table(d5,nm); assert n5==nm; print(f'{len(nm)} different facts, {time.time()-t:.0f}s')
    u,inv=np.unique(np.packbits(X4,axis=0).T,axis=0,return_inverse=True); inv=inv.ravel(); a=np.bincount(inv,d4['y']); b=np.bincount(inv,~d4['y']); print(f'{len(u)} different situations; {int(((a>0)&(b>0)).sum())} of them hold safe and unsafe renames, {int(a[(a>0)&(b>0)].sum())} safe ones cannot be told apart')
    for n,d in (('4 types',d4),('5 types',d5)): print(n); rep("today's planner",d['now'],d); rep('rule T, by hand',d['T'],d); g,ok,s=d['G'],d['GP'],d['y']; print(f"  rule GT, by hand, may rename more: accepts {int((g&ok&s).sum())} of the {int(s.sum())} safe ones, {int((g&ok&~s).sum())} of the {int((~s).sum())} others after adding methods, wrong {int((g&~ok).sum())}")
    pr=np.unique(d4['ns']); rng=np.random.default_rng(1); rng.shuffle(pr)
    for share in (0.01,0.1,1.0):
        t=time.time(); tr=np.isin(d4['ns'],pr[:int(len(pr)*share)]); R=learn(X4[:,tr],d4['y'][tr]); print(f'machine, learned from {share:.0%} of the programs with 4 types: {len(R)} cases, {sum(map(len,R))} facts, {time.time()-t:.0f}s')
        rep('learned from',apply(R,X4),d4,tr)
        if share<1: rep('4 types, never seen',apply(R,X4),d4,~tr)
        rep('5 types, never seen',apply(R,X5),d5)
        json.dump([[('' if i<len(nm) else 'NOT ')+nm[i%len(nm)] for i in r] for r in R],open(S+f'rule-{share}.json','w'),indent=0)
