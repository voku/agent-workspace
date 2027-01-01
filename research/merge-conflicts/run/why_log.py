"""Why does a changelog merge differ from the committed one? Every line that stands elsewhere, or is missing or added."""
import sys,json,collections,importlib.util,os
D=os.path.dirname(os.path.abspath(__file__)); W="/home/user/agent-workspace"
def load(repo):
    src=open(os.path.join(D,"compare.py")).read().split("with open(out")[0]
    g={}; old=sys.argv; sys.argv=["x",repo,"-","-"]; exec(compile(src,"c","exec"),g); sys.argv=old; return g
C=collections.Counter(); ex=collections.defaultdict(list)
for name in sorted(x[2:-6] for x in os.listdir(D) if x.startswith("c-")):
    g=load(W if name=="agent-workspace" else f"{W}/packages/{name}")
    for l in open(f"{D}/c-{name}.jsonl"):
        r=json.loads(l)
        for f in r["files"]:
            if f["kind"]!="changelog": continue
            o,a,b,w=(g["git"]("rev-parse",f"{r[k]}:{f['path']}").stdout.decode().strip() for k in ("base","a","b","merge"))
            want=g["text"](w)
            for way in ("git","union"):
                if f[way]!="other": continue
                rc,res,_=g["run3"]((lambda x,y,z:["git","merge-file","-p",*(["--union"] if way=="union" else []),x,y,z],""),(a,o,b))
                x,y=g["bag"](res,True),g["bag"](want,True); px,py=g["bag"](res,False),g["bag"](want,False)
                heads=lambda c:{h for h,_ in c}
                kind="same lines, other version" if px==py else None
                if not kind:
                    extra=px-py; miss=py-px
                    kind="repeated line only" if not miss and all(py[k] for k in extra) else "committed text differs"
                    if heads(x)!=heads(y): kind+=" + headings differ"
                    both=(x-y); moved=[(h,k) for (h,k) in both if py[k] and any(h2!=h for (h2,k2) in y if k2==k) and not k.startswith("#")]
                    if moved: kind+=" + lines under another version"
                C[(way,f["git"] if way=="union" else "-",kind)]+=1
                ex[(way,kind)].append((name,r["merge"][:10],[str(k)[:150] for k in list((x-y))[:3]],[str(k)[:150] for k in list((y-x))[:3]]))
for k,v in sorted(C.items()): print(v,k)
json.dump({str(k):v for k,v in ex.items()},open(f"{D}/why_log.json","w"),indent=1)
