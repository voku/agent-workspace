<?php // twice.php: a type that is declared twice, for two versions of something; unmodified planner; the program runs before and after
require '/home/user/agent-workspace/packages/agent-map/vendor/autoload.php';
$cases=['class twice in one file'=>[['a.php'=>'<?php
if (PHP_VERSION_ID > 80000) { class A { public function m(): string { return "new"; } } }
else { class A { public function m(): string { return "old"; } } }
echo (new A())->m();'],'A::m'],
'class twice in two files'=>[['a.php'=>'<?php
require PHP_VERSION_ID > 80000 ? __DIR__."/new.php" : __DIR__."/old.php"; echo (new A())->m();','new.php'=>'<?php class A { public function m(): string { return "new"; } }','old.php'=>'<?php class A { public function m(): string { return "old"; } }'],'A::m'],
'parent class twice in one file, child renamed'=>[['a.php'=>'<?php
if (PHP_VERSION_ID > 80000) { abstract class P { abstract public function m(): string; public function go(): string { return $this->m(); } } }
else { abstract class P { public function go(): string { return "old"; } } }
class A extends P { public function m(): string { return "A.m"; } }
echo (new A())->go();'],'A::m']];
foreach($cases as $n=>[$fs,$id]){ $d=sys_get_temp_dir().'/tw'.getmypid(); exec('rm -rf '.escapeshellarg($d)); mkdir("$d/src",0777,true); foreach($fs as $f=>$s) file_put_contents("$d/src/$f",$s); try{ $map=(new voku\AgentMap\Index\AgentMapBuilder())->build($d,['src'],[]); $p=(new voku\AgentMap\Rename\MethodRenamePlanner())->plan($map,$id,'zz'); }catch(Throwable $e){ echo "$n\n  ",get_class($e),': ',$e->getMessage(),"\n"; continue; } $before=trim((string)shell_exec("php $d/src/a.php 2>&1")); $by=[]; foreach($p->edits as $x) $by[$x->path][]=$x; foreach($by as $f=>$l){ usort($l,fn($a,$b)=>$b->startFilePos<=>$a->startFilePos); $s=file_get_contents("$d/$f"); foreach($l as $x) $s=substr($s,0,$x->startFilePos).$x->replacement.substr($s,$x->endFilePos+1); file_put_contents("$d/$f",$s); } echo "$n\n  plan: $p->status ",json_encode($p->blockers),', ',count($p->edits)," edits, ",count($p->blindSpots)," warnings\n  before: $before\n  after:  ",$p->status==='blocked'?'-':trim(substr(str_replace($d,'',(string)shell_exec("php $d/src/a.php 2>&1")),0,130)),"\n"; exec('rm -rf '.escapeshellarg($d)); }
