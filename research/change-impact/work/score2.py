import json,os,sys,statistics as sta
from collections import Counter,defaultdict
S=sys.argv[1]; sys.path.insert(0,S+'/work'); import sets2 as t; AB=t.AB; K=['A_g','A1_g','B_g','A_f','A1_f','B_f','C']; q=lambda v,x: sorted(v)[min(len(v)-1,int(x*len(v)))]
R={c:t.sets2(p,c) for p,c in t.P}; U={c:r for c,r in R.items() if r['M'] or r['dep']}
SELF=set(open(AB+'/selfsrc.txt').read().split())|{'tests/AgentMapSelfDogfoodTest.php'}; print('commits with a changed symbol',len(U)); base=sum(len(r['A_f']) for r in U.values())
for k in K: v=[len(r[k]) for r in U.values()]; print(f'  {k:5} median {sta.median(v):5} p90 {q(v,.9):4} total {sum(v):5}  vs A_f {sum(v)/base-1:+.2%}')
O={c:json.load(open(f'{AB}/obs/{c}.json')) for c in U if os.path.exists(f'{AB}/obs/{c}.json')}
EX={}; print('\ncommits compared at run time',len(O),'| test runs',sum(o['n_tests'] for o in O.values())); T=Counter(); cm=Counter(); miss=defaultdict(list); viol=[]; hid=[]
for c,o in O.items():
    r=U[c]; D={m for m in o['diff'] if m in r['both'] and any(v[1] for f,v in o['byfile'].get(m,{}).items() if f not in SELF)}
    new=lambda x: x not in r['both']   # a method the commit added or removed
    E={m for m in D if m in r['M'] or m in r['readers'] or any(k in r['M'] or new(k) for k in o['kids'].get(m,()))}
    while True:
        n={m for m in D-E if set(o['kids'].get(m,()))&E}
        if not n: break
        E|=n
    EX[c]=E; H=D-E; un=E-r['M']; seen=set(o['seen'])
    T['methods whose outcome differs']+=len(E); T['of them unchanged']+=len(un); T['changed, executed']+=len(r['M']&seen); T['changed, executed, differs']+=len(r['M']&D); T['hidden state only']+=len(H); hid+=[(c[:8],m) for m in H-r['A_f']]
    T['A_f executed']+=len(r['A_f']&seen); cm['some outcome differs']+=bool(E); cm['reaches an unchanged method']+=bool(un)
    for k in K: m=un-r[k]; T['missed by '+k]+=len(m); cm['missed by '+k]+=bool(m); miss[k]+=[(c[:8],x,o['kids'].get(x,[])) for x in m]
    viol+=[(c[:8],x.split('\\')[-1],o['ndiff'].get(x)) for x in E-r['C']]
print(json.dumps(T,indent=0)); print('commits',json.dumps(cm)); print('missed by A_f:'); [print('  ',c,m.split('\\')[-1],'<-',[x.split('\\')[-1] for x in k][:3]) for c,m,k in miss['A_f'][:25]]
print('differs although C stopped before it:',viol[:20]); print('hidden state, outside A_f:',len(hid),Counter(m.split('\\')[-1] for _,m in hid).most_common(12))
print('old tests that fail after the commit:',sum(bool(o['broken']) for o in O.values()),'commits,',sum(len(o['broken']) for o in O.values()),'tests; timeouts/old failures',sum(o['old_bad'] for o in O.values()))
