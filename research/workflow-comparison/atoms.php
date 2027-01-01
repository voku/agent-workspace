<?php
// Experiment J, step 1: how large are the decisions of agent-loop, and how many could a solver read without running PHP?
// atoms = different elementary yes/no questions in the conditions of one function; 2^atoms cases at most
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use PhpParser\{Node,NodeFinder,ParserFactory}; use PhpParser\Node\{Expr,Stmt};
$pp=new PhpParser\PrettyPrinter\Standard; $nf=new NodeFinder; $parser=(new ParserFactory)->createForHostVersion();
$pure=array_flip(['count','in_array','is_string','is_array','is_int','is_bool','is_null','isset','trim','strtolower','str_starts_with','str_ends_with','str_contains','array_key_exists','array_keys','array_values','array_filter','array_map','sprintf','implode','explode','strlen','max','min','array_merge','array_unique','array_diff','array_intersect','array_is_list','array_any','array_all','ctype_digit','preg_match','substr','sort','usort','strcmp','array_slice','iterator_to_array','array_find','array_column','ltrim','rtrim','str_replace']);
$atoms=function(Node $e) use (&$atoms,$pp): array {
  if ($e instanceof Expr\BinaryOp\BooleanAnd||$e instanceof Expr\BinaryOp\BooleanOr||$e instanceof Expr\BinaryOp\LogicalAnd||$e instanceof Expr\BinaryOp\LogicalOr) return [...$atoms($e->left),...$atoms($e->right)];
  if ($e instanceof Expr\BooleanNot) return $atoms($e->expr);
  $s=$pp->prettyPrintExpr($e); return in_array(strtolower($s),['true','false'],true)?[]:[str_replace(['!==','!='],['===','=='],$s)];
};
$rows=[];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/home/user/agent-workspace/packages/agent-loop/src',FilesystemIterator::SKIP_DOTS)) as $f) {
  if ($f->getExtension()!=='php') continue;
  foreach ($nf->findInstanceOf($parser->parse(file_get_contents((string)$f)),Stmt\ClassMethod::class) as $m) {
    if (!$m->stmts) continue; $a=[];
    foreach ($nf->find($m->stmts,fn($n)=>true) as $n) {
      $c=match(true){ $n instanceof Stmt\If_,$n instanceof Stmt\ElseIf_,$n instanceof Stmt\While_,$n instanceof Expr\Ternary=>[$n->cond], $n instanceof Expr\BinaryOp\BooleanAnd,$n instanceof Expr\BinaryOp\BooleanOr=>[$n], default=>[]};
      if ($n instanceof Expr\Match_) { $t=$n->cond instanceof Expr\ConstFetch&&strtolower((string)$n->cond->name)==='true'; foreach ($n->arms as $arm) foreach ($arm->conds??[] as $k) $c[]=$t?$k:new Expr\BinaryOp\Identical($n->cond,$k); }
      foreach ($c as $e) foreach ($atoms($e) as $s) $a[$s]=1;
    }
    $impure=0; foreach ($nf->find($m->stmts,fn($n)=>$n instanceof Expr\CallLike) as $c) { if ($c instanceof Expr\New_) continue; if ($c instanceof Expr\FuncCall&&$c->name instanceof Node\Name&&isset($pure[strtolower($c->name->getLast())])) continue; $impure++; }
    $rows[]=['f'=>substr((string)$f,strlen('/home/user/agent-workspace/packages/agent-loop/src/')).'::'.$m->name,'n'=>count($a),'impure'=>$impure,'loop'=>(bool)$nf->findFirst($m->stmts,fn($n)=>$n instanceof Stmt\Foreach_||$n instanceof Stmt\For_||$n instanceof Stmt\While_)];
  }
}
$b=array_filter($rows,fn($r)=>$r['n']>0); usort($b,fn($x,$y)=>$y['n']<=>$x['n']);
printf("%d methods, %d with conditions, %d conditions in total\n",count($rows),count($b),$T=array_sum(array_column($b,'n')));
foreach ([5,10,15,20,25] as $k) printf("  at most %d conditions: %d methods (%.1f%%)\n",$k,$c=count(array_filter($b,fn($r)=>$r['n']<=$k)),100*$c/count($b));
$p=array_filter($b,fn($r)=>$r['impure']===0); printf("self-contained (no call of other code): %d methods with %d conditions (%.0f%% of all), largest %d\n",count($p),array_sum(array_column($p,'n')),100*array_sum(array_column($p,'n'))/$T,max(array_column($p,'n')));
echo "largest of all:\n"; foreach (array_slice($b,0,8) as $r) echo "  {$r['n']} conditions, {$r['impure']} calls of other code: {$r['f']}\n";
echo "largest self-contained:\n"; foreach (array_slice(array_values($p),0,25) as $r) echo "  {$r['n']}".($r['loop']?' loop':'').": {$r['f']}\n";
file_put_contents('/tmp/claude-0/s/784279712180/scratchpad/expJ/atoms.json',json_encode($b));
