import subprocess,json,sys,os,shutil
from multiprocessing.pool import ThreadPool
S=sys.argv[1]; AB=S+'/ab'; V=S+'/dl/voku/agent-map/vendor'; r=json.load(open(AB+'/pairs.json'))[0][1]; G=f'{AB}/maps/{r}.graph.json'
def f(seed):
    d=f'{S}/work/mut{seed}'; shutil.rmtree(d,ignore_errors=True); m=json.loads(subprocess.run(['php','mutate.php',V,f'{AB}/rev/{r}',d,str(seed),sys.argv[2]],capture_output=True,text=True,cwd=S+'/work').stdout)
    bad=[x for x in subprocess.run(f'find {d} -name "*.php" | xargs -n40 -P2 php -l 2>&1 | grep -E "^(PHP )?(Parse|Fatal)" | head',shell=True,capture_output=True,text=True).stdout.split('\n') if x]
    q=subprocess.run(['php','equiv.php',V,f'{AB}/rev/{r}',d,G,G],capture_output=True,text=True,cwd=S+'/work'); e=json.loads(q.stdout) if q.stdout.startswith('{') else print('CRASH',(q.stdout+q.stderr)[-300:]) or dict(proven_changed=[]); return seed,m,e,bad
tot=0; pr=[]
for s,m,e,bad in ThreadPool(2).map(f,range(1,int(sys.argv[3])+1)): tot+=len(m); pr+=[(s,k,m.get(k)) for k in e['proven_changed']]; print('seed',s,'mutants',len(m),'syntax errors',len(bad))
json.dump(pr,open(S+'/work/mut-proven.json','w')); print('mutants',tot,'called equivalent',len(pr)); [print(s,k.split('\\')[-1],'|',d) for s,k,d in pr]
