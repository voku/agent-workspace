# wrong.py <dir>: which renames with five types does the rule of rule.json accept although they break? By answer of PHP, and the smallest two in full
import collections,json,os,sys
from synth import *
R=json.load(open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'rule.json'))); d=load('ex5.jsonl'); X,nm=table(d,sorted({f.removeprefix('NOT ') for r in R for f in r})); ix={n:i for i,n in enumerate(nm)}
a=np.zeros(d['N'],bool)
for r in R:
    c=np.ones(d['N'],bool)
    for f in r: c&=~X[ix[f[4:]]] if f.startswith('NOT ') else X[ix[f]]
    a|=c
w=np.flatnonzero(a&~d['y']); rows=[json.loads(l) for l in open(S+'ex5.jsonl')]; print(f"accepted {int(a.sum())}, wrong {len(w)}: {dict(collections.Counter(rows[i][3] for i in w))}; today's planner accepts {int(d['now'][w].sum())} of these {len(w)} too")
for i in sorted(w,key=lambda i:len(json.dumps(rows[i][1])))[:2]: print(json.dumps(rows[i][:4]))
