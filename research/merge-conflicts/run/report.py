import json,glob,collections,sys,os
d=sys.argv[1]; C=collections.Counter; kinds=collections.defaultdict(C); M=C(); wrong=collections.defaultdict(list)
for p in sorted(glob.glob(os.path.join(d,"c-*.jsonl"))):
    for l in open(p):
        r=json.loads(l); M["parallel"]+=1
        fs=[f for f in r["files"] if f["kind"]!="identical"]
        if fs: M["same file changed on both sides (B refuses)"]+=1
        conf=[f for f in r["files"] if f["git_conflict"]]
        if not r["clean"]:
            M["git conflict"]+=1
            if all(f["kind"]=="changelog" for f in conf): M["git conflict only in CHANGELOG"]+=1
            if conf and all(f.get("unnecessary") for f in conf): M["git conflict, all unnecessary"]+=1
        for f in fs:
            k="changelog" if f["kind"]=="changelog" else "php" if f["kind"]==".php" else "added_or_deleted" if f["kind"]=="added_or_deleted" else "other"
            c=kinds[k]; c["both changed"]+=1
            if k=="added_or_deleted": continue
            if f["unnecessary"]: c["unnecessary if refused"]+=1
            for a in ("git","fugue","union","giraf"):
                if a in f: c[a+":"+f[a]]+=1
                if a in f and f[a]=="other": wrong[(k,a)].append((r["repo"],r["merge"][:10],f["path"]))
            if f["git"]=="conflict": c["git conflict unnecessary" if f["unnecessary"] else "git conflict needed"]+=1
for k,v in M.items(): print(f"{v:5} {k}")
for k,c in kinds.items(): print("\n"+k); [print(f"  {c[x]:5} {x}") for x in sorted(c)]
json.dump({f"{k}/{a}":v for (k,a),v in wrong.items()}, open(os.path.join(d,"wrong.json"),"w"), indent=1)
