<?php
// maps.php <in.ser> <offset> <length> <out.ser>: the full check of each row with the real planner of main, timed; keeps the map of each program
[, $in,$off,$len,$out]=$argv; $pkg='/tmp/claude-0/s/784279712180/scratchpad/expG/f/old'; require "$pkg/vendor/autoload.php"; require __DIR__.'/../expE/plan/small.php'; ini_set('memory_limit','3G');
use voku\AgentMap\Index\AgentMapIndex;
$all=array_slice(unserialize(file_get_contents($in)),(int)$off,(int)$len,true); if(!$all) exit; $t0=microtime(true);
$dir=sys_get_temp_dir().'/g'.getmypid(); mkdir("$dir/src",0777,true); $src=[]; foreach($all as $ns=>[$m]) file_put_contents("$dir/src/$ns.php",$src[$ns]=text($m,$ns));
$t=microtime(true); $map=(new voku\AgentMap\Index\AgentMapBuilder())->build($dir,['src'],[],null,'3G'); $tb=microtime(true)-$t;
$F=$R=[]; foreach($map->files as $f) $F[$f->path][]=$f; foreach($map->relations as $r) $R[$r->file][]=$r;
$planner=new voku\AgentMap\Rename\MethodRenamePlanner(); $rows=$jobs=$maps=[]; $t=microtime(true);
foreach($all as $ns=>[$m,$decl,$base]){ $p="src/$ns.php"; $maps[$ns]=[$F[$p],$R[$p]??[]]; $one=new AgentMapIndex($map->schemaVersion,$map->root,$map->backend,$F[$p],$R[$p]??[],$map->diagnostics,$map->fingerprint,$map->localBindings,$map->localExits);
 foreach($m as $x=>$d) if($d['m']) foreach(array_keys($d['m']) as $q){ if($q!=='m') continue; $plan=$planner->plan($one,"$ns\\$x::m",'zz'); $fam=array_map(fn($f)=>substr($f,strlen("method:$ns\\"),-3),$plan->family); sort($fam); $rows["$ns:$x"]=[$plan->status,$fam,null];
  if($plan->edits!==[]){ if(count($plan->edits)!==count($fam)) exit("edits differ from the family in $ns\n"); $code=$src[$ns]; $ed=$plan->edits; usort($ed,fn($a,$b)=>$b->startFilePos<=>$a->startFilePos); foreach($ed as $e) $code=substr($code,0,$e->startFilePos).$e->replacement.substr($code,$e->endFilePos+1); $jobs["$ns:$x"]=[$ns,$code,$m,array_map(fn($y)=>in_array($y,$fam,true)?'zz':'m',$decl),$base]; } } }
$tp=microtime(true)-$t; $t=microtime(true); $meta=[$map->schemaVersion,$map->backend,$map->fingerprint];
$after=forked($jobs,function($k,$j){ [$ns,$code,$m,$name]=$j; $own=$ns."_".explode(":",$k)[1]; eval(substr(str_replace("namespace $ns;","namespace $own;",$code),5)); return ['r'=>reach($own,array_keys(array_filter($m,fn($d)=>$d['k']!=='trait')),$name)]; }); $to=microtime(true)-$t;
foreach($after as $k=>$r) $rows[$k][2]=$r===null||$r['r']!=$jobs[$k][4];
$whole=microtime(true)-$t0; file_put_contents($out,serialize(['rows'=>$rows,'maps'=>$maps,'meta'=>$meta,'t'=>[$tb,$tp,$to,$whole]])); exec('rm -rf '.escapeshellarg($dir));
$st=array_count_values(array_column($rows,0)); printf("%s %d: %d programs, %d renames %s, broken %d; map %.1f plan %.1f php %.1f whole %.1f\n",basename($in),$off,count($all),count($rows),json_encode($st),count(array_filter($rows,fn($r)=>$r[0]==='safe'&&$r[2])),$tb,$tp,$to,$whole);
