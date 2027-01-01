# rounds.py <dir> [smallest case]: counterexample rounds. Learn, decide fresh programs, add all of them with their answers, so also every mistake, and learn again.
# 40 % of the programs with five types are never used for learning. A case of the rule must accept at least <smallest case> renames that no other case accepts (3 in synth.py).
import sys,time
least=int(sys.argv[2]) if len(sys.argv)>2 else 3
from synth import *
t=time.time(); d4,d5=load('ex4.jsonl'),load('ex5.jsonl'); X4,nm=table(d4); X5,_=table(d5,nm)
pr=np.unique(d5['ns']); np.random.default_rng(7).shuffle(pr); k=len(pr); part=[np.isin(d5['ns'],pr[int(k*a):int(k*b)]) for a,b in((0,.2),(.2,.4),(.4,.6),(.6,1))]; hold=part[3]
X=X4; y=d4['y']; print(f'smallest case {least}; never used for learning: {int(hold.sum())} renames, {int((~d5["y"][hold]).sum())} of them unsafe')
for i in range(4):
    R=learn(X,y,least); a=apply(R,X5); w=a&~d5['y']; print(f'round {i}: {len(R)} cases, {sum(map(len,R))} facts; held back: safe ones accepted {100*(a&d5["y"]&hold).sum()/(d5["y"]&hold).sum():.1f} %, wrong {int((w&hold).sum())}   {time.time()-t:.0f}s',flush=True)
    if i<3: X=np.concatenate([X,X5[:,part[i]]],axis=1); y=np.concatenate([y,d5['y'][part[i]]])
