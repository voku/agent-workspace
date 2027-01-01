"""Run tests of revision T against instrumented src of revision R; return {(test,method,input):(outs,kids)} and test results."""
import subprocess,os,sys,json,glob,shutil,time,xml.etree.ElementTree as X
S=os.environ.get('ABS') or sys.argv[1]; AB=S+'/ab'; GIT=AB+'/../dl/voku-hist'
def tree(r,t,tag):
    d=f'{AB}/tr/{r[:12]}-{t[:12]}-{tag}'; shutil.rmtree(d,ignore_errors=True); os.makedirs(d+'/.tmp'); os.makedirs(d+'/.out'); os.makedirs(d+'/.ini')
    subprocess.run(f'git -C {GIT} archive {r} | tar x -C {d} && rm -rf {d}/tests && git -C {GIT} archive {t} tests | tar x -C {d} && cp -al {AB}/rev/{r}/vendor {d}/vendor',shell=True,check=True)
    x=subprocess.run(['php',S+'/work/instrument.php',S+'/dl/voku/agent-map/vendor',d],capture_output=True,text=True)
    if x.returncode: raise Exception(x.stdout[-300:]+x.stderr[-300:])
    open(d+'/.ini/ab.ini','w').write(f'auto_prepend_file={S}/work/AbTrace.php\nmemory_limit=3G\n'); return d
def run(d,files,to=90,flt=None):
    rec={}; res={}
    for f in files:
        if not os.path.exists(d+'/'+f): continue
        j=d+'/.out/j.xml'
        try: subprocess.run(['php','vendor/bin/phpunit','--no-progress','--do-not-cache-result','--log-junit',j,f]+(['--filter',flt] if flt else []),cwd=d,capture_output=True,timeout=to,env={**os.environ,'TMPDIR':d+'/.tmp','AB_ROOT':d,'AB_OUT':d+'/.out','PHP_INI_SCAN_DIR':':'+d+'/.ini'})
        except subprocess.TimeoutExpired: res[f]='timeout'
        if os.path.exists(j):
            try: root=X.parse(j).getroot()
            except X.ParseError: os.remove(j); continue
            for t in root.iter('testcase'): res[f+'::'+t.get('name')]='skip' if t.find('skipped') is not None else 'bad' if t.find('failure') is not None or t.find('error') is not None else 'pass'
            os.remove(j)
        for o in glob.glob(d+'/.out/*.tsv'):
            for l in open(o,errors='replace'):
                q=l.rstrip('\n').split('\t')
                if len(q)<5: continue
                k=(f+'|'+q[0],q[1],q[2]); a=rec.setdefault(k,[set(),set()]); a[0]|=set(q[3].split(',')); a[1]|=set(x for x in q[4].split(',') if x)
            os.remove(o)
        shutil.rmtree(d+'/.tmp',ignore_errors=True); os.makedirs(d+'/.tmp')
    return rec,res
if __name__=='__main__':
    P=json.load(open(AB+"/pairs.json")); p,c=P[int(sys.argv[2])]; fs=sys.argv[3:]; t0=time.time(); d=tree(c,c,'x'); t1=time.time(); r,s=run(d,fs); print('tree %.1fs run %.1fs'%(t1-t0,time.time()-t1),len(r),'keys',len({k[1] for k in r}),'methods',{v:list(s.values()).count(v) for v in set(s.values())})
    r2,_=run(d,fs); both=set(r)&set(r2); print('second run: same keys',len(both),'differing outcome',sum(r[k][0]!=r2[k][0] for k in both),{k[1] for k in both if r[k][0]!=r2[k][0]})
    print([k for k in s if s[k]=='bad'][:5]); shutil.rmtree(d)
