import json,os,sys,io,contextlib
S=sys.argv[1]; sys.path.insert(0,S+'/work')
with contextlib.redirect_stdout(io.StringIO()): import score2 as z
import statistics as sta; from collections import Counter
AB=z.AB; X={}
for c,r in z.U.items():
    f=f'{AB}/flow{os.environ.get("FLOW","")}/{c}.json'
    if not os.path.exists(f): continue
    d=json.load(open(f)); h={}
    for s in('old','new'):
        for m,w in (d[s]['hit'] or {}).items(): h.setdefault(m,set()).update(w)
    X[c]=dict(D=({m for m in h if m in r['both']}|r['M']|r['readers']),why=h,down={m for s in('old','new') for m in d[s]['down'] if m in r['both']},unsup=Counter({k:v for s in('old','new') for k,v in (d[s]['unsup'] or {}).items()}),sec=d['sec'],rel=len({m for m in r['both'] if m in h}))
if __name__=='__main__':
    U={c:z.U[c] for c in X}; v=lambda n:[len(x) for x in n]; tA=sum(len(r['A_f']) for r in U.values())
    def line(n,sets): a=[len(x) for x in sets]; print(f'  {n:26} median {sta.median(a):5} total {sum(a):5}  vs A {sum(a)/tA-1:+.1%}')
    print(len(X),'commits'); line('A all callers',[r['A_f'] for r in U.values()]); line('A direct callers',[r['A1_f'] for r in U.values()]); line('B',[r['B_f'] for r in U.values()]); line('C',[r['C'] for r in U.values()]); line('D',[X[c]['D'] for c in U]); line('D within A',[X[c]['D']&U[c]['A_f'] for c in U])
    np=[c for c in U if not any(k.startswith('package') for k in U[c]['dep'])]; a=sum(len(U[c]['A_f']) for c in np); d=sum(len(X[c]['D']) for c in np); print('  without package upgrades: A',a,'D',d,f'{d/a-1:+.1%}'); print('  commits where D is smaller than A:',sum(len(X[c]['D'])<len(U[c]['A_f']) for c in U))
    miss=[]; un=0
    for c in U:
        if c in z.EX: e=z.EX[c]-U[c]['M']; un+=len(e); miss+=[(c[:8],m) for m in e-X[c]['D']]
    print('  observed changed outcomes in unchanged methods',un,'missed by D',len(miss)); [print('    ',c,m.split('\\')[-1]) for c,m in miss[:20]]
    w=Counter(); [w.update({'+'.join(sorted(X[c]['why'].get(m,())))}) for c in U for m in X[c]['D']-U[c]['M']-U[c]['readers']]; print('  why an unchanged method is in D:',w.most_common(12)); u=Counter(); [u.update(X[c]['unsup']) for c in U]; print('  unsupported constructs:',u.most_common(8)); print('  D outside A:',sum(len(X[c]['D']-U[c]['A_f']) for c in U),'| callees that receive changed values:',sum(len(X[c]['down']-U[c]['A_f']) for c in U),'| seconds median',round(sta.median(X[c]['sec'] for c in U),1),'max',round(max(X[c]['sec'] for c in U)))
    if len(sys.argv)>2: [print(c[:8],{k:len(v) for k,v in(('M',U[c]['M']),('A',U[c]['A_f']),('C',U[c]['C']),('D',X[c]['D']))},'seen diff',len(z.EX.get(c,()))) for c in U]
