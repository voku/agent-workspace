"""How far does impact travel? Per distance from the changed symbols: methods to inspect, executed, and with a different outcome."""
import json,os,sys; S=sys.argv[1]; sys.path.insert(0,S+'/work'); import score2 as z
from collections import Counter,deque
n=Counter(); ex=Counter(); df=Counter(); parentdiff=Counter()
for c,o in z.O.items():
    r=z.U[c]; p={c:p for p,c in z.t.P}[c]; rev=z.t.st.callers(p,c); d={m:0 for m in r['M']|r['readers']}; q=deque(d); E=z.EX[c]; seen=set(o['seen'])
    while q:
        m=q.popleft()
        for y in rev[m]:
            if y in r['both'] and y not in d: d[y]=d[m]+1; q.append(y)
    for m,k in d.items():
        k=min(k,9); n[k]+=1; ex[k]+=m in seen; df[k]+=m in E
        if k and m in seen: h=any(m in rev[x] and x in E for x in E); parentdiff[h,m in E]+=1
print('\ndistance  to inspect  executed  outcome differs'); [print(f'{k:8} {n[k]:11} {ex[k]:9} {df[k]:9}   {df[k]/max(1,ex[k]):.0%}') for k in sorted(n)]
print('executed callers, (some direct callee differs, caller differs):',dict(parentdiff))
