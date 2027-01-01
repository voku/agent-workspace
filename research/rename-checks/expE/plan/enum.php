<?php
// enum.php <max types> : every program with one method name "m", up to renaming of its types. Counts only.
ini_set('memory_limit','6G');
function subsets(array $a): array { $r=[[]]; foreach($a as $x) foreach($r as $s) $r[]=[...$s,$x]; return $r; }
/** exact canonical text: the smallest encoding over all orders of the types */
function perms(array $a): array { if(count($a)<2) return [$a]; $r=[]; foreach($a as $i=>$x){ $b=$a; unset($b[$i]); foreach(perms(array_values($b)) as $p) $r[]=[$x,...$p]; } return $r; }
function canon(array $m): string { static $P=[]; $by=['interface'=>[],'trait'=>[],'class'=>[]]; foreach($m as $n=>$d) $by[$d['k']][]=$n; $best=null;
 foreach(perms($by['interface']) as $pi) foreach(perms($by['trait']) as $pt) foreach(perms($by['class']) as $pc){ $o=[...$pi,...$pt,...$pc]; $ix=array_flip($o); $s=''; foreach($o as $n){ $d=$m[$n]; $f=function(array $e)use($ix){ $e=array_map(fn($y)=>$ix[$y],$e); sort($e); return implode('',$e); }; $s.=$d['k'][0].($d['abs']??0).($d['m']['m']??'-').'e'.$f($d['ext']??[]).'i'.$f($d['imp']??[]).'u'.$f($d['use']??[]).'p'.(isset($d['par'])?$ix[$d['par']]:'').';'; } if($best===null||$s<$best) $best=$s; }
 return $best; }
function connected(array $m): bool { $adj=[]; foreach($m as $n=>$d) foreach([...($d['ext']??[]),...($d['imp']??[]),...($d['use']??[]),...(isset($d['par'])?[$d['par']]:[])] as $y){ $adj[$n][]=$y; $adj[$y][]=$n; } $k=array_key_first($m); $in=[$k=>1]; $t=[$k]; while($t){ $n=array_pop($t); foreach($adj[$n]??[] as $y) if(!isset($in[$y])){ $in[$y]=1; $t[]=$y; } } return count($in)===count($m); }
function grow(array $m,array $I,array $T,array $C,int $ni,int $nt,int $nc): Generator {
 if($ni){ $x='I'.count($I); foreach(subsets($I) as $e) foreach([[],['m'=>'abs']] as $d) yield from grow($m+[$x=>['k'=>'interface','ext'=>$e,'m'=>$d]],[...$I,$x],$T,$C,$ni-1,$nt,$nc); return; }
 if($nt){ $x='T'.count($T); foreach(subsets($T) as $u) foreach([null,'abs','con','prot','priv'] as $d) yield from grow($m+[$x=>['k'=>'trait','use'=>$u,'m'=>$d?['m'=>$d]:[]]],$I,[...$T,$x],$C,0,$nt-1,$nc); return; }
 if($nc){ $x='C'.count($C); foreach([null,...$C] as $p) foreach(subsets($I) as $i) foreach(subsets($T) as $u) foreach([[0,null],[1,null],[0,'con'],[0,'prot'],[0,'priv'],[1,'abs']] as [$a,$d]) yield from grow($m+[$x=>['k'=>'class','abs'=>$a,'par'=>$p,'imp'=>$i,'use'=>$u,'m'=>$d?['m'=>$d]:[]]],$I,$T,[...$C,$x],0,0,$nc-1); return; }
 yield $m; }
function programs(int $n): Generator { for($nc=1;$nc<=$n;$nc++) for($ni=0;$ni+$nc<=$n;$ni++){ $nt=$n-$nc-$ni; $seen=[]; foreach(grow([],[],[],[],$ni,$nt,$nc) as $m){ if(!connected($m)) continue; if(!array_filter($m,fn($d)=>$d['m'])) continue; $c=canon($m); if(isset($seen[$c])) continue; $seen[$c]=1; yield $m; } } }
if(realpath($argv[0])===__FILE__) for($n=1;$n<=(int)$argv[1];$n++){ $t=microtime(true); $c=0; foreach(programs($n) as $_) $c++; printf("%d types: %d programs, %.1fs\n",$n,$c,microtime(true)-$t); }
