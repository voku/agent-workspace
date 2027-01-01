import json,glob,sys
from collections import Counter
S=sys.argv[1]; sys.path.insert(0,S+'/work'); import sets as st
r=st.P[0][1]; rev=st.callers(r,r); own=st.graph(r)['methods']; T=Counter(); miss={}
for f in sorted(glob.glob(S+'/ab/mut/*.json')):
    d=json.load(open(f)); m=d['m']; A={m}; q=[m]
    if d.get('v')!=2: T['old format']+=1; continue
    while q:
        for y in rev[q.pop()]:
            if y in own and y not in A: A.add(y); q.append(y)
    E=set(d['E'])-{m}; ran=set(d['ran']); T['faults']+=1; T['E']+=len(E); T['faults with an affected caller']+=bool(E); T['caught by a test']+=d['killed']>0; T['A ran']+=len((A&ran)-{m}); A1={m}|{y for y in rev[m] if y in own}
    for k,X in dict(A=A,A1=A1,B={m},**{k:({x for x in v if x in own}|{m} if v is not None else A) for k,v in d['hit'].items()}).items():
        T['n '+k]+=len(X&A) if k=='D_full' else len(X); T['miss '+k]+=len(E-X)

        if E-X and k in('A','D_full','D_rm','D_rmvw'): miss.setdefault(k,[]).append((m.split('\\')[-1],d['fault'][:45],[x.split('\\')[-1] for x in E-X][:4]))
for k,v in T.items(): print(k,v, f"{v/T['n A']-1:+.1%}" if k.startswith('n ') else '')
[print(k,x) for k,v in miss.items() for x in v]
