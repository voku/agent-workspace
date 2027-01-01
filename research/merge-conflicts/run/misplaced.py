"""Entries that stand below a released version today, but were not there when that version was tagged.
Compares the section of each version in its tag with the section in main. One line = one line of the file."""
import subprocess,re,sys,collections,os,json
W="/home/user/agent-workspace/packages"; H=re.compile(r"^## \[?v?(\d+\.\d+\.\d+[^\]\s]*)\]?")
def git(r,*a):
    x=subprocess.run(["git","-C",f"{W}/{r}",*a],capture_output=True); return x.stdout.decode("utf-8","replace") if x.returncode==0 else ""
def sec(t):
    d={}; cur=None
    for l in t.split("\n"):
        if l.startswith("## "):
            m=H.match(l); cur=m[1] if m else None
            if cur: d.setdefault(cur,[])
        elif cur and l.strip(): d[cur].append(l.rstrip())
    return d
norm=lambda s: re.sub(r"\W+"," ",s).strip().lower()
out=[]
for r in sys.argv[1:]:
    now=sec(git(r,"show","origin/main:CHANGELOG.md")); n=v=0; hit=collections.Counter()
    for tag in git(r,"tag","--merged","origin/main").split():
        ver=tag.lstrip("v")
        if ver not in now: continue
        then=sec(git(r,"show",f"{tag}:CHANGELOG.md")).get(ver)
        if then is None: continue
        v+=1; old=collections.Counter(map(norm,then))
        # only new entries (lines that start one), not reworded text
        for l in now[ver]:
            if l.startswith("- ") and not old[norm(l)]: hit[ver]+=1; out.append((r,ver,l[:170]))
    print(f"{r:24} versions compared {v:4}  entries added after the tag {sum(hit.values()):3}  in versions {len(hit)}")
json.dump(out,open(os.path.dirname(os.path.abspath(__file__))+"/misplaced.json","w"),indent=1)
for o in out[:45]: print(o)
