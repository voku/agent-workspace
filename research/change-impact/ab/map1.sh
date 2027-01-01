#!/bin/bash
AB=$1; r=$2; o=$AB/maps/$r.graph.json; [ -s $o ] && exit 0
t=$(mktemp -d $AB/maps/tmp.XXXX)
php $AB/../dl/voku/agent-map/bin/agent-map build --root=$AB/rev/$r --paths=src --out=$t/m.json --backend=phpstan >$t/log 2>&1 || { echo "FAIL $r $(tail -c 200 $t/log)"; }
[ -s $t/m.relations.json ] && python3 - $t $o <<'PY'
import json,sys
t,o=sys.argv[1:]
rel=json.load(open(t+'/m.relations.json'))['relations']; E=set(); amb=0
for x in rel:
    if x['kind'] in('calls','instantiates','overrides','implements','extends','declares_method','property_access'):
        if x['kind']=='property_access': continue
        for y in x['target_ids']: E.add((x['kind'],x['source_id'],y))
        if x['kind']=='calls' and not x['target_ids']: amb+=1
f=json.load(open(t+'/m.json'))['files']
json.dump({'edges':sorted(E),'unresolved_calls':amb,'methods':{f"method:{s['fqn']}::{m['name']}":{**{k:m.get(k) for k in('parameters','native_return_type','phpdoc_return_type','resolved_return_type','static','visibility','abstract','line_start','line_end')},'path':q['path']} for q in f for s in q['symbols'] for m in s.get('methods',[])}},open(o,'w'))
PY
rm -rf $t
