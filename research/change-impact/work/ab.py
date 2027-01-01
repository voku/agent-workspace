"""Inspection sets per commit for A, B, C, from that commit's own two graphs."""
import json,subprocess,os,sys
from multiprocessing.pool import ThreadPool
from collections import defaultdict,deque
S=sys.argv[1]; AB=S+'/ab'; P=json.load(open(AB+'/pairs.json')); os.makedirs(AB+'/eq',exist_ok=True); G=lambda r: f'{AB}/maps/{r}.graph.json'
def eq(pc):
    p,c=pc; o=f'{AB}/eq/{c}.json'
    if os.path.exists(o) or not (os.path.exists(G(p)) and os.path.exists(G(c))): return
    try: r=subprocess.run(['php',S+'/work/equiv.php',S+'/dl/voku/agent-map/vendor',f'{AB}/rev/{p}',f'{AB}/rev/{c}',G(p),G(c)],capture_output=True,text=True,timeout=300)
    except subprocess.TimeoutExpired: print('TIMEOUT',c[:8]); return
    try: json.loads(r.stdout); open(o,'w').write(r.stdout)
    except Exception: print('CRASH',c[:8],(r.stdout+r.stderr)[-300:])
if __name__=='__main__':
    ThreadPool(int(sys.argv[2])).map(eq,P[:int(sys.argv[3])] if len(sys.argv)>3 else P,chunksize=1); print(len(os.listdir(AB+'/eq')),'done')
