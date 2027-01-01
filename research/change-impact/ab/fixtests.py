"""For each fix commit F: which of F's test methods fail on F's parent and pass on F?"""
import subprocess,json,os,sys,re,xml.etree.ElementTree as X,shutil,time
from multiprocessing.pool import ThreadPool
AB=os.getcwd(); R=AB+'/../dl/voku-hist'; P=json.load(open('pairs.json')); g=lambda *a: subprocess.run(['git','-C',R,*a],capture_output=True,text=True).stdout
def tree(src,tests):
    """revision `src` with the tests of revision `tests`"""
    d=f'{AB}/mix/{src[:12]}-{tests[:12]}'
    if not os.path.exists(d+'/.ok'):
        os.makedirs(d,exist_ok=True); subprocess.run(f'git -C {R} archive {src} | tar x -C {d} && rm -rf {d}/tests && git -C {R} archive {tests} tests | tar x -C {d} && cp -al {AB}/rev/{src}/vendor {d}/vendor && touch {d}/.ok',shell=True,check=True)
    return d
def run(src,tests,files,flt=None,to=120):
    d=tree(src,tests); out={}
    for f in files:
        j=f'{d}/{os.path.basename(f)}.{os.getpid()}.{time.time_ns()}.xml'; tmp=d+'/.tmp'; os.makedirs(tmp,exist_ok=True)
        a=['php','-d','memory_limit=2G','vendor/bin/phpunit','--no-progress','--do-not-cache-result','--log-junit',j,f]+(['--filter',flt] if flt else [])
        try: subprocess.run(a,cwd=d,capture_output=True,timeout=to,env={**os.environ,'TMPDIR':tmp})
        except subprocess.TimeoutExpired: pass
        if os.path.exists(j):
            try: root=X.parse(j).getroot()
            except X.ParseError: os.remove(j); continue   # killed at the time limit
            for t in root.iter('testcase'):
                k=f+'::'+t.get('name'); bad=t.find('failure') if t.find('failure') is not None else t.find('error')
                out[k]=('skip' if t.find('skipped') is not None else 'pass',0,'') if bad is None else ('fail' if bad.tag=='failure' else 'error',0,(bad.text or '')[:600])
            os.remove(j)
    return out
def one(pc):
    p,c=pc; fs=[x for x in g('diff','--name-only','--diff-filter=AM',p,c,'--','tests').split() if x.endswith('Test.php')]
    if not fs: return None
    a=run(p,c,fs); b=run(c,c,fs)
    return dict(fix=c,parent=p,subject=g('log','-1','--format=%s',c).strip(),files=fs,n=len(b),red={k:a.get(k,('missing',0,''))[::2] for k,v in b.items() if v[0]=='pass' and a.get(k,('missing',))[0]!='pass'},notpass_at_fix=[k for k,v in b.items() if v[0]!='pass'])
if __name__=='__main__':
    fx=[x for x in P if g('log','-1','--format=%s',x[1]).lower().startswith('fix')]
    r=[x for x in ThreadPool(int(sys.argv[1])).imap_unordered(one,fx) if x]; json.dump(r,open('fixtests.json','w'),indent=1)
    red=[(x['fix'][:8],k,v) for x in r for k,v in x['red'].items()]
    print('fixes with tests',len(r),'fixes with a red test',sum(1 for x in r if x['red']),'red tests',len(red)); import collections; print(collections.Counter(v[0] for _,_,v in red)); print('not passing at the fix itself',sum(len(x['notpass_at_fix']) for x in r))
