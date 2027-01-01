"""Calls seen at run time at one revision against the agent-map graph of that same revision."""
import os,sys,json,shutil
S=sys.argv[1]; os.environ['ABS']=S; sys.path.insert(0,S+'/work'); import trace_ab as tr, sets as st
from multiprocessing.pool import ThreadPool
from collections import Counter,defaultdict
i=int(sys.argv[2]); r=st.P[i][1]; L=sorted(((int(l.split()[1])/1000,l.split()[2]) for l in open(st.AB+'/head-tests.txt')),reverse=True); fs=[f for t,f in L if t<float(sys.argv[3]) and 'SelfDogfood' not in f]
def go(k):
    d=tr.tree(r,r,f'dyn{i}-{k}'); x=tr.run(d,fs[k::4]); shutil.rmtree(d); return x
E=defaultdict(int); M=set(); n=0
for rec,res in ThreadPool(4).map(go,range(4)):
    n+=len(res)
    for (t,m,_),(o,kids) in rec.items():
        M.add(m)
        for y in kids: E[m,y]+=1
g=st.graph(r); own=set(g['methods']); rev=st.callers(r,r); ov={(a,b) for k,a,b in g['edges'] if k=='overrides'}; miss=[(a,b) for a,b in E if a in own and b in own and a not in rev[b]]
json.dump(dict(rev=r,pairs=[list(x) for x in E],missing=miss),open(f'{st.AB}/dyn{i}.json','w'))
print('revision',r[:8],'tests',n,'methods executed',len(M&own),'of',len(own),'| distinct run-time call pairs',len(E),'| not in the graph',len(miss)); print(Counter(b.split('\\')[-1].split('::')[1] for a,b in miss).most_common(12)); [print('  ',a.split('\\')[-1],'->',b.split('\\')[-1]) for a,b in miss[:30]]
