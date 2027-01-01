"""For each entry of misplaced.json: was its text first written by a commit that the tag does not contain?
And was there, at the tag, no entry in any section that is nearly the same text (then it was only reworded)?"""
import json,subprocess,difflib,re,collections,os
D=os.path.dirname(os.path.abspath(__file__)); W="/home/user/agent-workspace/packages"
git=lambda r,*a: subprocess.run(["git","-C",f"{W}/{r}",*a],capture_output=True,text=True,errors="replace")
res=collections.Counter()
for r,v,l in json.load(open(D+"/misplaced.json")):
    tag=next(t for t in (v,"v"+v) if git(r,"rev-parse","-q","--verify",t).returncode==0)
    then=[x for x in git(r,"show",f"{tag}:CHANGELOG.md").stdout.split("\n") if x.startswith("- ")]
    near=max((difflib.SequenceMatcher(None,l,x[:170]).ratio() for x in then),default=0)
    key=l[2:82]
    first=[c for c in git(r,"log","--format=%h","--reverse","-S",key,"origin/main","--","CHANGELOG.md").stdout.split("\n") if c][:1]
    after=bool(first) and git(r,"merge-base","--is-ancestor",first[0],tag).returncode!=0
    k="reworded later" if near>=0.6 else "written after the release" if after else "written before the release, moved or added later"
    res[(r,k)]+=1
    if k!="reworded later": print(r,v,k,first, git(r,"log","-1","--format=%cs %s",first[0]).stdout.strip()[:80] if first else "", "| tag", git(r,"log","-1","--format=%cs",tag).stdout.strip())
print(dict(res))
