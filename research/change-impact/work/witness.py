"""For each regression: run the red test on culprit^ and culprit, both instrumented. In which methods does the wrong behaviour show?"""
import os,sys,json,re,shutil
S=sys.argv[1]; os.environ['ABS']=S; sys.path.insert(0,S+'/work'); import trace_ab as tr, sets as st
from bisect_flt import flt
from multiprocessing.pool import ThreadPool
AB=st.AB; par={c:p for p,c in st.P}
def one(a):
    F,c,tests=a; o=f'{AB}/wit/{F[:8]}-{c[:8]}.json'
    if os.path.exists(o): return
    p=par[c]; x=tr.tree(p,F,'wo'+F[:6]); y=tr.tree(c,F,'wn'+F[:6]); fs=sorted({t.split('::')[0] for t in tests}); fl=flt([t.split('::',1)[1] for t in tests])
    ra,sa=tr.run(x,fs,90,fl); rb,sb=tr.run(y,fs,90,fl); r2,_=tr.run(x,fs,90,fl); both=set(ra)&set(rb); df={k for k in both if not ra[k][0]&rb[k][0] and r2.get(k,ra[k])[0]==ra[k][0]}
    s=st.sets(p,c); mo,mn=set(st.graph(p)['methods']),set(st.graph(c)['methods']); src={k[1] for k in df}|s['changed']|(mo^mn); E={k[1] for k in df if k[1] in s['changed'] or (ra[k][1]|rb[k][1])&src}
    json.dump(dict(fix=F,commit=c,tests=tests,old=sa,new=sb,shows=sorted({k[1] for k in df}),explained=sorted(E)),open(o,'w')); shutil.rmtree(x); shutil.rmtree(y)
if __name__=='__main__':
    os.makedirs(AB+'/wit',exist_ok=True); W=[]
    for f in os.listdir(AB+'/bis'):
        b=json.load(open(f'{AB}/bis/{f}')); g={}
        for x in b['found']: g.setdefault(x['commit'],[]).append(x['test'])
        W+=[(b['fix'],c,t) for c,t in g.items()]
    ThreadPool(3).map(one,W,chunksize=1); fixm=lambda F: json.load(open(f'{AB}/eq/{F}.json'))
    for f in sorted(os.listdir(AB+'/wit')):
        w=json.load(open(f'{AB}/wit/{f}')); s=st.sets(par[w['commit']],w['commit']); E=set(w['shows'])&s['both']; U=E-s['changed']; e=fixm(w['fix']); site={m for m in e['text_changed'] if m in s['both']}
        print('\n#',f[:-5],'old',set(w['old'].values()),'new',set(w['new'].values()),'| culprit changed',len(s['changed']),'| wrong behaviour shows in',len(E),'methods,',len(U),'of them unchanged'); print('   shows, covered: ',{k:f'{len(U&s[k])}/{len(U)}' for k in('A','A1','B','C')},' fix site, covered:',{k:f'{len(site&s[k])}/{len(site)}' for k in('changed','A','A1','B','C')})
        print('   unchanged but wrong:',[m.split('\\')[-1] for m in sorted(U)][:7]); print('   fixed in:',[m.split('\\')[-1]+('*' if m in s['changed'] else '') for m in sorted(site)][:9])
