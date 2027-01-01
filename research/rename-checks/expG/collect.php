<?php
// collect.php <out claims.ser> <versions glob> <prog.ser...>: distinct (program, family) that any version calls safe, and every single declaration
ini_set('memory_limit','8G'); $out=$argv[1]; $prog=[]; foreach(array_slice($argv,3) as $f) $prog+=unserialize(file_get_contents($f)); $c=[]; foreach($prog as $ns=>[$m]) foreach($m as $x=>$d) if(isset($d['m']['m'])) $c["$ns:$x"]=1; $single=count($c); $n=0; $err=$hang=[];
foreach(glob($argv[2]) as $f){ $r=unserialize(file_get_contents($f)); foreach($r['hang'] as $h=>$_) $hang[$h]=($hang[$h]??0)+1; foreach($r['err'] as $e=>$k) $err[$e]=($err[$e]??0)+$k; foreach($r['res'] as $v=>$rows) foreach($rows as $k=>$fam) if($fam!==null){ $n++; $c[strstr($k,':',true).':'.$fam]=1; } }
file_put_contents($out,serialize(['prog'=>$prog,'claims'=>array_keys($c)])); printf("%d programs, %d single renames, %d distinct claims from %d safe plans\nhang: %s\nerrors: %s\n",count($prog),$single,count($c),$n,json_encode($hang),json_encode($err));
