import json,glob,collections,sys,os
T=collections.Counter(); files=collections.Counter(); per={}
for p in sorted(glob.glob(os.path.join(sys.argv[1],"m-*.jsonl"))):
    c=collections.Counter()
    for l in open(p):
        r=json.loads(l); c["merges"]+=1
        conc=r["ahead_a"]>0 and r["ahead_b"]>0
        if not conc: c["ff"]+=1; continue
        c["concurrent"]+=1
        if r["clean"]:
            c["clean"]+=1
            if not r["same_tree"]: c["clean_but_other_tree"]+=1
        else:
            c["conflict"]+=1
            for f in r["files"]: files[(r["repo"],f)]+=1
    per[p]=c; T+=c
    print(os.path.basename(p)[2:-6].ljust(24),dict(c))
print("TOTAL",dict(T))
k=collections.Counter()
for (r,f),n in files.items():
    kind="CHANGELOG" if "CHANGELOG" in f else "composer" if "composer" in f else os.path.splitext(f)[1]
    k[kind]+=n
print(k.most_common(20)); print(files.most_common(25))
