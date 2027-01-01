"""For each fix with a red test: did that test ever pass earlier? If so, which commit broke it? = an actual regression."""
import os,sys,json,re,subprocess
S=sys.argv[1]; os.chdir(S+'/ab'); sys.path.insert(0,S+'/ab'); from fixtests import run,P,g
from multiprocessing.pool import ThreadPool
par={c:p for p,c in P}; STEP=5
def flt(names): return '/::('+'|'.join(sorted({re.escape(re.sub(r' with data set.*','',n)).replace('/','\\/') for n in names}))+')( with data set.*)?$/'
def one(x):
    try: return one_(x)
    except Exception as e: print('ERR',x['fix'][:8],repr(e)[-300:],flush=True); return dict(fix=x['fix'],subject=x['subject'],found=[],lost=[])
def one_(x):
    o=f'{S}/ab/bis/{x["fix"]}.json'
    if os.path.exists(o): return json.load(open(o))
    red=x['red']; files=sorted({k.split('::')[0] for k in red}); f=flt([k.split('::',1)[1] for k in red]); F=x['fix']
    anc=set(g('rev-list',x['parent']).split()); revs=[r for r in g('rev-list','--topo-order',x['parent']).split() if r in {q for pc in P for q in pc}]; memo={}; lost=[]
    def st(r):
        if r not in memo: a=run(r,F,files,f,60); memo[r]={k:a.get(k,('missing',0,''))[::2] for k in red}; subprocess.run(['rm','-rf',f'{S}/ab/mix/{r[:12]}-{F[:12]}'])
        return memo[r]
    ix=[i for i in (0,1,2,3,5,8,12,18,27,40,58,80,110,145,190) if i<len(revs)]+[len(revs)-1]; ix=sorted(set(ix)) if revs else []; found=[]
    for i in ix: st(revs[i])
    for k in red:
        good=[i for i in ix if st(revs[i])[k][0]=='pass']
        if not good: continue
        hi=good[0]; lo=max([i for i in ix if i<hi],default=0)
        while hi-lo>1:
            m=(hi+lo)//2
            if st(revs[m])[k][0]=='pass': hi=m
            else: lo=m
        bad,ok=revs[lo],revs[hi]; rng=[c for c in g('rev-list','--topo-order',f'{ok}..{bad}').split() if c in par]; hit=[]
        if len(rng)<=12: hit=[c for c in rng if st(par[c])[k][0]=='pass' and st(c)[k][0]!='pass']
        for c in hit: found.append(dict(test=k,commit=c,parent=par[c],inlist=True,parent_status='pass',child_status=st(c)[k]))
        if not hit: lost.append(dict(test=k,good=ok,bad=bad,bad_status=st(bad)[k],listed_in_range=len(rng)))
    r=dict(fix=F,parent=x['parent'],subject=x['subject'],revs=len(revs),probed=len(memo),found=found,lost=lost); json.dump(r,open(o,'w')); return r
if __name__=='__main__':
    os.makedirs('bis',exist_ok=True); X=[x for x in json.load(open('fixtests.json')) if x['red']]; R=list(ThreadPool(int(sys.argv[2])).imap_unordered(one,X))
    print(len(X),'fixes;',sum(bool(r['found']) for r in R),'with a test that passed at an earlier revision'); [print(r['fix'][:8],r['subject'][:70],'|',{(f['commit'][:8],f['parent_status'],f['child_status'][0]) for f in r['found']}) for r in R if r['found']]

    print('errors or unresolved:',[(r['fix'][:8],len(r['lost']),r['lost'][0]['bad'][:8],r['lost'][0]['listed_in_range']) for r in R if r.get('lost')])
