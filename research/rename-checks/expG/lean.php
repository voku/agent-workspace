<?php
// lean.php: the source of the real planner without reading files (these programs have no calls, callables or aliases), and its mechanical mutants
require_once '/home/user/agent-workspace/packages/agent-map/vendor/autoload.php';
use PhpParser\Node; use PhpParser\NodeTraverser; use PhpParser\NodeVisitorAbstract; use PhpParser\ParserFactory; use PhpParser\PrettyPrinter\Standard;
final class LeanLocator { private int $n=0; public function __construct(string $r){} public function traitAliases(string $p,string $f): array { return []; } public static function aliasesOf($c): array { return []; } public function declaration(...$a): array { $this->n+=10; return ['start_file_pos'=>$this->n,'end_file_pos'=>$this->n,'actual'=>'m']; } public function call(...$a): array { throw new LogicException('call'); } }
final class LeanRemover { public function __construct(string $r){} public function hasNonFirstClassCallableReference(...$a): bool { return false; } }
final class LeanScanner { public function scan(...$a) { return null; } }
function lean(): string { $s=file_get_contents('/home/user/agent-workspace/packages/agent-map/src/Rename/MethodRenamePlanner.php'); $n=0;
 $s=str_replace(['use voku\AgentMap\Removal\MethodNodeRemover;','use voku\AgentMap\Reference\NonPhpReferenceScanner;'],["use LeanRemover as MethodNodeRemover;\nuse LeanLocator as SourceNameLocator;","use LeanScanner as NonPhpReferenceScanner;"],$s,$n); if($n!==2) exit("imports\n");
 $s=str_replace('$staleEntries = $map->staleEntries();','$staleEntries = [];',$s,$n); if($n!==1) exit("stale\n");
 $s=preg_replace('/(private function firstClassCallablesAreResolved\([^{]*\{)/s','$1 return true;',$s,-1,$n); if($n!==1) exit("fcc\n"); return $s; }
/** the places that can be mutated, by function; with $do = [index, variant] that one is changed */
final class Mutator extends NodeVisitorAbstract { public array $sites=[]; private int $i=0; private ?string $fn=null; public function __construct(private ?array $do=null){}
 const IN=['plan','family','uncoveredTraitMethodBlockers','follow'];
 public function enterNode(Node $n){ if($n instanceof Node\Stmt\ClassMethod) $this->fn=$n->name->toString(); return null; }
 private function site(Node $n,array $variants): ?array { $k=$this->i++; $p=new Standard(); $this->sites[$k]=['fn'=>$this->fn,'line'=>$n->getStartLine(),'variants'=>array_keys($variants)]; if($this->do&&$this->do[0]===$k) return [$variants[$this->do[1]]]; return null; }
 public function leaveNode(Node $n){ if(!in_array($this->fn,self::IN,true)) { return null; } if($this->fn==='plan'&&$n->getStartLine()>65+0&&$n->getStartLine()>$GLOBALS['planEnd']) return null; $r=null; $c=fn(string $v)=>new Node\Expr\ConstFetch(new Node\Name($v));
  if($n instanceof Node\Stmt\If_){ $a=clone $n; $a->cond=$c('true'); $b=clone $n; $b->cond=$c('false'); $r=$this->site($n,['true'=>$a,'false'=>$b]); }
  elseif($n instanceof Node\Expr\BinaryOp\BooleanAnd||$n instanceof Node\Expr\BinaryOp\BooleanOr||$n instanceof Node\Expr\BinaryOp\Plus) $r=$this->site($n,['left'=>$n->left,'right'=>$n->right]);
  elseif($n instanceof Node\Stmt\Expression&&$n->expr instanceof Node\Expr\Assign&&(($n->expr->var instanceof Node\Expr\Variable&&$n->expr->var->name==='blockers'&&!($n->expr->expr instanceof Node\Expr\Array_&&$n->expr->expr->items===[]))||($n->expr->var instanceof Node\Expr\ArrayDimFetch&&$n->expr->var->var instanceof Node\Expr\Variable&&in_array($n->expr->var->var->name,['blockers','queue','types','owners'],true)))) $r=$this->site($n,['drop'=>new Node\Stmt\Nop()]);
  elseif($n instanceof Node\Stmt\Expression&&$n->expr instanceof Node\Expr\AssignOp\Plus) $r=$this->site($n,['drop'=>new Node\Stmt\Nop()]);
  return $r?$r[0]:null; } }
function tree(): array { static $a=null; return unserialize($a??=serialize((new ParserFactory())->createForHostVersion()->parse(lean()))); }
$GLOBALS['planEnd']=(function(){ foreach(explode("\n",lean()) as $i=>$l) if(str_contains($l,'$blockers = [...$blockers, ...$this->collisionBlockers(')) return $i; exit("end\n"); })();
function sites(): array { $m=new Mutator(); $t=new NodeTraverser(); $t->addVisitor($m); $t->traverse(tree()); return $m->sites; }
/** defines the class G\<name>\MethodRenamePlanner and returns its name */
function planner(string $name,?array $do): string { $t=new NodeTraverser(); $t->addVisitor(new Mutator($do)); $ast=$t->traverse(tree()); $code=(new Standard())->prettyPrint($ast); $code=preg_replace('/^declare\(strict_types=1\);/','',ltrim($code)); $code=preg_replace('/namespace voku\\\\AgentMap\\\\Rename;/',"namespace G\\$name; use voku\\AgentMap\\Rename\\MethodRenamePlan; use voku\\AgentMap\\Rename\\MethodRenameDefinition; use voku\\AgentMap\\Rename\\AnonymousMethod;",$code,1,$n); if($n!==1) exit("ns\n"); eval($code); return "G\\$name\\MethodRenamePlanner"; }
if(realpath($argv[0])===__FILE__){ $k=0; $src=explode("\n",lean()); foreach(sites() as $i=>$s) foreach($s['variants'] as $v){ $k++; printf("%2d %-6s %-30s %4d %s\n",$i,$v,$s['fn'],$s['line'],substr(trim($src[$s['line']-1]),0,110)); planner("t$i$v",[$i,$v]); } echo "$k mutants of the planner\n"; }
