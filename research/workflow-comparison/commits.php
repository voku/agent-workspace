<?php
// Experiment J, step 7: the last real changes of RunPolicyEvaluator, before against after, on recorded and random inputs
declare(strict_types=1); error_reporting(0);
$argv=['x','0','0']; require __DIR__.'/diff2.php'; chdir('/home/user/agent-workspace/packages/agent-loop');
mt_srand(5); $in=[]; foreach(glob(D.'/inputs/*') as $f) { $x=@unserialize(base64_decode(file_get_contents($f))); if(is_array($x)) $in[]=$x; } $rec=count($in); for($i=0;$i<12000;$i++) $in[]=$build($sample());
$load=function(string $ref){ static $n=0; $src=shell_exec("git show $ref:src/Run/RunPolicyEvaluator.php 2>/dev/null"); if(!$src) return null; $c='C'.(++$n); try{ eval(substr(preg_replace('/final (readonly )?class RunPolicyEvaluator/','final $1class '.$c,$src),5)); }catch(Throwable $e){return null;} $q='voku\AgentLoop\Run\\'.$c; return new $q; };
$kinds=function($o,$x){ try{ $r=$o->evaluate(...$x); $a=(array)$r; return json_encode(array_values(array_filter($a,fn($v,$k)=>!str_contains((string)$k,'nextAction')||str_contains((string)$k,'Kind'),ARRAY_FILTER_USE_BOTH))); }catch(Throwable $t){return 'throws '.$t::class;} };
foreach(array_filter(explode("\n",shell_exec("git log --no-merges -n 40 --format=%h%x09%ad%x09%s --date=short origin/main -- src/Run/RunPolicyEvaluator.php"))) as $l){ [$h,$d,$s]=explode("\t",$l); $a=$load("$h^"); $b=$load($h); if(!$a||!$b){echo "$h ? not loadable: $s\n";continue;}
 $r=$q=$t=$w=0; foreach($in as $i=>$x){ $p=$run($a,$x);$n=$run($b,$x); if(str_starts_with($p,'throws Error')||str_starts_with($n,'throws Error')) {$t++;continue;} if($p!==$n){ $i<$rec?$r++:$q++; if($kinds($a,$x)!==$kinds($b,$x)) $w++; } }
 printf("%s %s recorded %4d, random %5d differ, %5d of them in state or kind%s | %s\n",$h,$d,$r,$q,$w,$t?" ($t not runnable)":'',mb_substr($s,0,88)); }
