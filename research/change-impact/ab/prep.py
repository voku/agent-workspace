"""Check out every parent/child revision with a vendor/ that matches its own composer.json."""
import subprocess,json,hashlib,os,sys
from multiprocessing.pool import ThreadPool
AB=sys.argv[1]; R=AB+'/../dl/voku-hist'
g=lambda *a: subprocess.run(['git','-C',R,*a],capture_output=True,text=True,check=True).stdout
cs=open(AB+'/commits').read().split(); pairs=[(g('rev-parse',c+'^').strip(),c) for c in cs]
json.dump(pairs,open(AB+'/pairs.json','w')); revs=sorted({r for p in pairs for r in p}); sets={}
for r in revs:
    d=json.loads(g('show',r+':composer.json')); k=hashlib.md5(json.dumps({**d['require'],**d.get('require-dev',{})},sort_keys=True).encode()).hexdigest()[:8]
    sets.setdefault(k,[]).append(r)
def vend(k):
    d=f'{AB}/vendor/{k}'; os.makedirs(d,exist_ok=True)
    open(d+'/composer.json','w').write(g('show',sets[k][0]+':composer.json'))
    if not os.path.exists(d+'/vendor/autoload.php'):
        p=subprocess.run(['composer','update','-q','--no-interaction','--no-progress','--no-scripts','--no-plugins'],cwd=d,capture_output=True,text=True)
        if p.returncode: return k,p.stderr[-300:]
    return k,'ok'
print([x for x in ThreadPool(4).map(vend,sets) if x[1]!='ok'] or 'all vendor sets ok',len(sets))
def co(a):
    k,r=a; d=f'{AB}/rev/{r}'
    if not os.path.exists(d+'/vendor'):
        os.makedirs(d,exist_ok=True)
        subprocess.run(f'git -C {R} archive {r} | tar x -C {d} && cp -al {AB}/vendor/{k}/vendor {d}/vendor',shell=True,check=True)
ThreadPool(4).map(co,[(k,r) for k in sets for r in sets[k]]); print('revisions ready',len(revs))
