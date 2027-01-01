"""Same changed symbols for every approach. *_g = agent-map graph as it is, *_f = with the source-level dependencies it lacks."""
import json,os,sys,re,subprocess
from collections import defaultdict,deque,Counter
S=sys.argv[1]; sys.path.insert(0,S+'/work'); import sets as st; AB=st.AB; P=st.P; NS={'voku/agent-graph':'voku\\AgentGraph\\','voku/simple-php-code-parser':'voku\\SimplePhpParser\\'}
sy=lambda r: json.load(open(f'{AB}/sym/{r}.json'))
def composer(r): return json.loads(subprocess.run(['git','-C',AB+'/../dl/voku-hist','show',r+':composer.json'],capture_output=True,text=True).stdout)['require']
def seeds(p,c):
    a,b=sy(p),sy(c); ch={k for k in a['sym'] if k in b['sym'] and a['sym'][k]!=b['sym'][k]}; x,y=composer(p),composer(c); pk={NS[k] for k in NS if x.get(k)!=y.get(k)}; return a,b,ch,pk
def dependents(p,c,a,b,ch,pk,both):
    dep=defaultdict(set); mode={}; 
    for d in (a,b):
        for s,r in d['ref'].items():
            for k,l in r.items():
                for t in l: dep[t].add((s,k))
        for cl in d['sup']: dep['head:'+cl]|={('method:'+cl+'::'+m.split('::')[-1],'member') for m in d['ref'] if m.startswith('method:'+cl+'::')}|{x for x in dep.get('type:'+cl,())}
    out={}
    for s in ch:
        q=[s]; seen={s}; r=set()
        while q:
            for t,k in dep[q.pop()]:
                if t.startswith('method:'):
                    if t in both: r.add(t)
                elif t not in seen: seen.add(t); q.append(t)
        out[s]=r
    for n in pk:
        r=set()
        for rev in (p,c):
            for k,x,y in st.graph(rev)['edges']:
                if k in('calls','instantiates') and y.split(':',1)[1].startswith(n) and x in both: r.add(x)
        out['package:'+n]=r
    return out
IN_GRAPH={'head':True,'prop':True,'const':False,'package':True}
def sets2(p,c):
    s=st.sets(p,c); both=s['both']; a,b,ch,pk=seeds(p,c); dep=dependents(p,c,a,b,ch,pk,both); rev=st.callers(p,c); mo,mn=st.graph(p)['methods'],st.graph(c)['methods']
    sig={m for m in both if any(json.dumps(mo[m].get(k),sort_keys=True)!=json.dumps(mn[m].get(k),sort_keys=True) for k in st.SIG)}
    def close(seed,go):
        z=set(seed); q=deque(x for x in z if go(x))
        while q:
            for y in rev[q.popleft()]:
                if y in both and y not in z:
                    z.add(y)
                    if go(y): q.append(y)
        return z
    M=s['changed']; full=set().union(*dep.values()) if dep else set(); g=set().union(*([v for k,v in dep.items() if IN_GRAPH[k.split(':')[0]]] or [set()])); one=lambda m: {y for x in m for y in rev[x] if y in both}
    r=dict(both=both,M=M,dep=dep,readers=full,why=s['why'],C=s['C'],added=s['added'],removed=s['removed'])
    for t,d in(('g',g),('f',full)): r['A_'+t]=close(M|d,lambda x:True); r['A1_'+t]=M|d|one(M); r['B_'+t]=close(M|d,lambda x:x in sig)
    return r
if __name__=='__main__':
    kinds=Counter(); nm=Counter(); un=Counter(); only=[]
    for p,c in P:
        r=sets2(p,c); ks={k.split(':')[0] for k in r['dep']}; [nm.update([k]) for k in ks]; un['commits with a non-method change']+=bool(ks); un['only non-method']+=bool(ks) and not r['M']
        for k,v in r['dep'].items(): kinds[k.split(':')[0]]+=1; un['users of changed '+k.split(':')[0]]+=len(v)
        ks and only.append((c[:8],{k:len(v) for k,v in r['dep'].items()} if len(r['dep'])<4 else len(r['dep']),'methods',len(r['M']),'A_g',len(r['A_g']),'A_f',len(r['A_f']),'B_f',len(r['B_f']),'C',len(r['C'])))
    print('changed symbols',dict(kinds)); print('commits',dict(nm)); print(dict(un)); [print(x) for x in only]
