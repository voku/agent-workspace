#!/bin/bash
AB=$1; r=$2; o=$AB/sites/$r.json; [ -s $o ] && exit 0
t=$(mktemp -d $AB/sites/tmp.XXXX)
php $AB/../dl/voku/agent-map/bin/agent-map build --root=$AB/rev/$r --paths=src --out=$t/m.json --backend=phpstan >$t/log 2>&1 || echo "FAIL $r"
[ -s $t/m.relations.json ] && python3 -c "
import json,sys
o=[[x['kind'][0],x['source_id'],x['target_ids'],x['start_file_pos'],x['end_file_pos'],x['resolution']] for x in json.load(open('$t/m.relations.json'))['relations'] if x['kind'] in('calls','property_access','instantiates','overrides')]
json.dump(o,open('$o','w'))"
rm -rf $t
