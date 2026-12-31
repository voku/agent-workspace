<?php // err.php: a call whose receiver PHPStan cannot type because a part before it is unknown; unmodified planner
require '/home/user/agent-workspace/packages/agent-map/vendor/autoload.php';
$cases=['closure bound to the class, self:: is another class'=>'class A { public static function this() { return new self(); } public function m() { return "A.m"; } }
class T { public static function go() { $f = static function () { return self::this()->m(); }; return \Closure::bind($f, null, A::class)(); } }
echo T::go();','method that only __call knows'=>'class A { public function __call($n, $a) { return $this; } public function m() { return "A.m"; } }
echo (new A())->unknown()->m();','untyped parameter'=>'class A { public function m() { return "A.m"; } }
function f($x) { return $x->m(); }
echo f(new A());'];
foreach(array_slice($cases,0,1) as $n=>$c){ $d=sys_get_temp_dir().'/er'.getmypid(); @mkdir("$d/src",0777,true); $src="<?php\n$c\n"; file_put_contents("$d/src/a.php",$src); $map=(new voku\AgentMap\Index\AgentMapBuilder())->build($d,['src'],[]); $p=(new voku\AgentMap\Rename\MethodRenamePlanner())->plan($map,'A::this','zz'); $e=$p->edits; usort($e,fn($a,$b)=>$b->startFilePos<=>$a->startFilePos); $s=$src; foreach($e as $x) $s=substr($s,0,$x->startFilePos).$x->replacement.substr($s,$x->endFilePos+1); file_put_contents("$d/b.php",$s); echo "$n\n  plan: $p->status, ",count($p->blindSpots)," warnings\n  before: ",shell_exec("php $d/src/a.php 2>&1"),"\n  after:  ",trim(substr(str_replace($d,'',(string)shell_exec("php $d/b.php 2>&1")),0,160)),"\n"; exec('rm -rf '.escapeshellarg($d)); }
