<?php
// obs.php: the observations of a row, as fixed in RULES.md
function edges(array $m,string $n,string $e): array { return $e==='par'?(isset($m[$n]['par'])?[$m[$n]['par']]:[]):($m[$n][$e]??[]); }
/** all types that the edges lead to from $n, without $n */
function up(array $m,string $n,array $es): array { $in=[]; $t=[$n]; while($t){ $y=array_pop($t); foreach($es as $e) foreach(edges($m,$y,$e) as $z) if(!isset($in[$z])){ $in[$z]=1; $t[]=$z; } } unset($in[$n]); return $in; }
function down(array $m,string $n,array $es): array { $r=[]; foreach($m as $y=>$_) if($y!==$n&&isset(up($m,$y,$es)[$n])) $r[$y]=1; return $r; }
const FORMS=['abs','con','prot','priv','none'];
const RELS=['above','below','sameparent','ifabove','ifbelow','implementer','trait','traitabove','traitbelow','user','ifofbelow','rest'];
function obsS(array $m,string $x,string $q='m'): array { $d=$m[$x]; $o=['s.kind'=>$d['k'],'s.form'=>$d['m'][$q],'s.abs'=>$d['abs']??0]; $S=array_fill_keys(RELS,[]);
 if($d['k']==='class'){ $S['above']=up($m,$x,['par']); $S['below']=down($m,$x,['par']); foreach($S['above'] as $a=>$_) $S['sameparent']+=down($m,$a,['par']); $S['sameparent']=array_diff_key($S['sameparent'],$S['above'],$S['below'],[$x=>1]); }
 $ifs=fn(string $n)=>array_filter(up($m,$n,['par','imp','ext']),fn($y)=>$m[$y]['k']==='interface',ARRAY_FILTER_USE_KEY); $trs=fn(string $n)=>up($m,$n,['use']);
 if($d['k']!=='trait') $S['ifabove']=$ifs($x); if($d['k']==='interface'){ $S['ifbelow']=down($m,$x,['ext']); foreach($m as $y=>$e) if($e['k']==='class'&&isset($ifs($y)[$x])) $S['implementer'][$y]=1; }
 $S['trait']=$trs($x); foreach($S['above'] as $a=>$_) $S['traitabove']+=$trs($a); foreach($S['below'] as $a=>$_){ $S['traitbelow']+=$trs($a); $S['ifofbelow']+=array_diff_key($ifs($a),$S['ifabove']); } if($d['k']==='trait') $S['user']=down($m,$x,['use']);
 $S['rest']=array_diff_key(array_fill_keys(array_keys($m),1),[$x=>1],...array_values($S));
 foreach(RELS as $r){ $n=array_fill_keys(FORMS,0); foreach($S[$r] as $y=>$_) $n[$m[$y]['m'][$q]??'none']++; foreach($n as $f=>$c) $o["s.$r.$f"]=min(2,$c); } return $o; }
function obsP(array $m,string $x,array $decl,array $base,string $q='m'): array { $res=count(array_keys($decl,$x,true)); $runs=$child=$parent=$if=$else=0; $above=up($m,$x,['par']); foreach($base as $k=>$v){ [$X,$D]=explode(' as ',$k); $is=$v==="$x#$q"; if($is){ $runs++; if($X!==$x) $child=1; if(isset($above[$D])) $parent=1; if($m[$D]['k']==='interface') $if=1; } elseif($D===$x) $else=1; } return ['p.resolves'=>min(3,$res),'p.runs'=>min(3,$runs),'p.child'=>$child,'p.parent'=>$parent,'p.interface'=>$if,'p.ownerelse'=>$else]; }
/** @param ?array{same: bool, visible: string} $one the program with only this declaration renamed; null = PHP does not load it */
function obsR(?array $one): array { return $one===null?['r.loads'=>0,'r.same'=>'n/a','r.visible'=>'n/a']:['r.loads'=>1,'r.same'=>(int)$one['same'],'r.visible'=>$one['visible']]; }
/** the program with the declarations of $fam renamed to zz */
function textR(array $m,string $ns,array $fam): string { $o="<?php\nnamespace $ns;\n"; foreach($m as $x=>$d){ $h=match($d['k']){'interface'=>"interface $x".($d['ext']?' extends '.implode(', ',$d['ext']):''),'trait'=>"trait $x",'class'=>($d['abs']?'abstract ':'')."class $x".($d['par']?" extends {$d['par']}":'').($d['imp']?' implements '.implode(', ',$d['imp']):'')}; $o.="$h {\n"; foreach($d['use']??[] as $u) $o.="use $u;\n"; foreach($d['m'] as $q=>$t){ $y=in_array($x,$fam,true)?'zz':$q; $o.=match(true){ $d['k']==='interface'=>"public function $y();",$t==='abs'=>"abstract public function $y();",default=>['con'=>'public','priv'=>'private','prot'=>'protected'][$t]." function $y() { return '$x#$q'; }"}."\n"; } $o.="}\n"; } return $o; }
/** which declaration each type has under the name */
function owners(string $ns,array $m,string $code,string $name): array { $at=[]; $cur=''; foreach(explode("\n",$code) as $k=>$l){ if(preg_match('/^(?:abstract )?(?:interface|trait|class) (\w+)/',$l,$z)) $cur=$z[1]; if(str_contains($l,"function $name(")) $at[$k+1]=$cur; } $r=[]; foreach($m as $D=>$d) if($d['k']!=='trait'&&method_exists("$ns\\$D",$name)) $r[$D]=$at[(new ReflectionMethod("$ns\\$D",$name))->getStartLine()]??'?'; return $r; }
