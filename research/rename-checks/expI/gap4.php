<?php // gap4.php: the unmodified planner of agent-map; the new name is in an interface that the class has only through another interface or its parent
require '/home/user/agent-workspace/packages/agent-map/vendor/autoload.php';
$cases=['protected method, name in the interface of an interface'=>['<?php
interface Top { public static function zz(); }
interface Mid extends Top {}
abstract class A implements Mid { protected static function m() { return "A.m"; } public static function go() { return self::m(); } }
class B extends A { public static function zz() { return "B.zz"; } }
echo B::go();','A::m'],'same, interface directly'=>['<?php
interface Top { public static function zz(); }
abstract class A implements Top { protected static function m() { return "A.m"; } public static function go() { return self::m(); } }
class B extends A { public static function zz() { return "B.zz"; } }
echo B::go();','A::m'],'abstract class, interface of an interface, no child has the name'=>['<?php
interface Top { public function zz(int $a); }
interface Mid extends Top {}
abstract class A implements Mid { public function m() { return "A.m"; } }
echo "loads";','A::m']];
foreach($cases as $n=>[$src,$id]){ $d=sys_get_temp_dir().'/g4'.getmypid(); @mkdir("$d/src",0777,true); file_put_contents("$d/src/a.php",$src); $map=(new voku\AgentMap\Index\AgentMapBuilder())->build($d,['src'],[]); $p=(new voku\AgentMap\Rename\MethodRenamePlanner())->plan($map,$id,'zz'); $e=$p->edits; usort($e,fn($a,$b)=>$b->startFilePos<=>$a->startFilePos); $s=$src; foreach($e as $x) $s=substr($s,0,$x->startFilePos).$x->replacement.substr($s,$x->endFilePos+1); file_put_contents("$d/b.php",$s); $before=(string)shell_exec("php $d/src/a.php 2>&1"); $after=$p->status==='blocked'?'-':(string)shell_exec("php $d/b.php 2>&1"); echo "$n\n  plan: $p->status ",json_encode($p->blockers),"\n  before: $before\n  after:  ",trim(substr(str_replace($d,'',$after),0,220)),"\n"; exec('rm -rf '.escapeshellarg($d)); }
