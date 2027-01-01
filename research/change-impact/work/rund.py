import json,subprocess,os,sys,time
from multiprocessing.pool import ThreadPool
S=sys.argv[1]; sys.path.insert(0,S+'/work'); import sets2 as t; AB=t.AB; OUT='flow'+os.environ.get('FLOW',''); os.makedirs(AB+'/'+OUT,exist_ok=True); None
def f(pc):
    p,c=pc; o=f'{AB}/{OUT}/{c}.json'; a,b=(f'{AB}/sites/{r}.json' for r in(p,c))
    if os.path.exists(o) or not(os.path.exists(a) and os.path.exists(b)): return
    pk=t.seeds(p,c)[3]; t0=time.time()
    try: r=subprocess.run(['php',S+'/work/flow.php',S+'/dl/voku/agent-map/vendor',f'{AB}/rev/{p}',f'{AB}/rev/{c}',a,b,','.join(pk)],capture_output=True,text=True,timeout=int(sys.argv[3]))
    except subprocess.TimeoutExpired: print('TIMEOUT',c[:8],flush=True); return
    try: d=json.loads(r.stdout)
    except Exception: print('CRASH',c[:8],(r.stdout+r.stderr)[-300:],flush=True); return
    d['sec']=time.time()-t0; json.dump(d,open(o,'w'))
ThreadPool(int(sys.argv[2])).map(f,[x for x in t.P][:int(sys.argv[4]) if len(sys.argv)>4 else None],chunksize=1); print(len(os.listdir(AB+'/'+OUT)),'done')
