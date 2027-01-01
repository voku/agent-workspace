import json,os,sys
from collections import defaultdict,deque,Counter
S=sys.argv[1]; AB=S+'/ab'; P=json.load(open(AB+'/pairs.json')); C={}
def graph(r):
    if r not in C: C[r]=json.load(open(f'{AB}/maps/{r}.graph.json'))
    return C[r]
def callers(p,c):
    rev=defaultdict(set)
    for r in (p,c):
        d=graph(r); up=defaultdict(set); mt=d['methods']; ch=defaultdict(set)
        for k,a,b in d['edges']:
            if k in('implements','extends'): ch[b.split(':',1)[1]].add(a.split(':',1)[1])
        for k,a,b in d['edges']:
            if k=='calls': t=[b]
            elif k=='instantiates': t=['method:'+b.split(':',1)[1]+'::__construct']
            else: continue
            for x in t:
                if not x.startswith('method:') or '::' not in x: continue
                rev[x].add(a); cl,n=x[7:].rsplit('::',1); q=[cl]; seen=set()   # a call to an interface method may land in every implementation
                while q:
                    y=q.pop()
                    for z in ch[y]:
                        if z not in seen: seen.add(z); q.append(z); rev[f'method:{z}::{n}'].add(a)
    return rev
SIG=('parameters','native_return_type','phpdoc_return_type','static','visibility','abstract')
def sets(p,c):
    e=json.load(open(f'{AB}/eq/{c}.json')); mo,mn=graph(p)['methods'],graph(c)['methods']; both=set(mo)&set(mn); ch=set(e['text_changed'])&both
    sig={m for m in both if json.dumps([mo[m].get(k) for k in SIG],sort_keys=True)!=json.dumps([mn[m].get(k) for k in SIG],sort_keys=True)}
    rev=callers(p,c); lost=(set(mo)^set(mn))
    def close(seed,go):
        s=set(seed); q=deque(x for x in s if go(x))
        while q:
            for y in rev[q.popleft()]:
                if y in both and y not in s:
                    s.add(y)
                    if go(y): q.append(y)
        return s
    A=close(ch,lambda x:True); A1=ch|{y for x in ch for y in rev[x] if y in both}
    B=close(ch|(sig&ch),lambda x:x in sig); D=set(e['not_proven'])&both
    # C examines changed or impacted methods; a proven one is a stop, no person or model has to look at it
    return dict(both=both,changed=ch,A=A,A1=A1,B=B,C=D,proven_changed=set(e['proven_changed'])&both,why=e['not_proven'],added=len(e['added']),removed=len(e['removed']))
if __name__=='__main__':
    import statistics as st
    rows=[(c,sets(p,c)) for p,c in P if os.path.exists(f'{AB}/eq/{c}.json')]; use=[(c,s) for c,s in rows if s['changed'] or s['C']]
    q=lambda v,x: sorted(v)[min(len(v)-1,int(x*len(v)))]
    print(len(rows),'commits,',len(use),'with a changed method'); print('changed methods',sum(len(s['changed']) for _,s in use),'proven equivalent',sum(len(s['proven_changed']) for _,s in use))
    for k in('changed','A','A1','B','C'):
        v=[len(s[k]) for _,s in use]; print(f'{k:8} median {st.median(v):6} p90 {q(v,.9):5} total {sum(v)}')
    print('C \\ A (reached by C, not by the call graph):',sum(len(s['C']-s['A']) for _,s in use))
    w=Counter(); [w.update(s['why'][m].split(':')[0]+(':'+s['why'][m].split(':')[1][:26] if 'unsupp' in s['why'][m] else '') for m in s['changed']&s['C']) for _,s in use]; print('changed, not proven, why:',w.most_common(14))
    w=Counter(); [w.update(s['why'][m].split(':')[0]+(':'+s['why'][m].split(':')[1][:26] if 'unsupp' in s['why'][m] else '') for m in s['C']-s['changed']) for _,s in use]; print('unchanged text, not proven, why:',w.most_common(8))
    for c,s in use[:12]: print(c[:8],{k:len(s[k]) for k in('changed','proven_changed','A','A1','B','C')})
