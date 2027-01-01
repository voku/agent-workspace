<?php
// Experiment J, step 4: every field that RunPolicyEvaluator reads, with the values it is compared with (read from the source)
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use PhpParser\{Node,NodeFinder,ParserFactory,NodeTraverser}; use PhpParser\Node\{Expr,Stmt,Scalar}; use PhpParser\NodeVisitor\NameResolver;
$nf=new NodeFinder; $ast=(new ParserFactory)->createForHostVersion()->parse(file_get_contents('/home/user/agent-workspace/packages/agent-loop/src/Run/RunPolicyEvaluator.php'));
$tr=new NodeTraverser; $tr->addVisitor(new NameResolver); $ast=$tr->traverse($ast);
$d=[]; $unknown=[]; $pp=new PhpParser\PrettyPrinter\Standard;
$lit=function(Node $e): array { if($e instanceof Scalar\String_) return [$e->value]; if($e instanceof Scalar\Int_) return [$e->value]; if($e instanceof Expr\ConstFetch) { $c=strtolower((string)$e->name); return $c==='true'?[true]:($c==='false'?[false]:[]);} 
  if($e instanceof Expr\ClassConstFetch&&$e->class instanceof Node\Name&&$e->name instanceof Node\Identifier) { $c=$e->class->toString()==='self'?'voku\AgentLoop\Run\RunPolicyEvaluator':$e->class->toString(); $v=(new ReflectionClassConstant($c,$e->name->name))->getValue(); return is_array($v)?$v:[$v instanceof BackedEnum?$v->value:$v]; } return []; };
foreach ($nf->findInstanceOf($ast,Stmt\ClassMethod::class) as $m) { $vars=[];
  $field=function(Node $e) use (&$field,&$vars): ?string {
    if($e instanceof Expr\BinaryOp\Coalesce) return $field($e->left);
    if($e instanceof Expr\MethodCall&&$e->name instanceof Node\Identifier&&preg_match('/^reference(State|Action|Reason|Owner)$/',$e->name->name,$k)&&($a=$e->getArgs()[1]->value??null) instanceof Scalar\String_) return $a->value.'.'.strtolower($k[1]);
    if($e instanceof Expr\ArrayDimFetch&&$e->dim instanceof Scalar\String_) { $p=$e->var instanceof Expr\Variable&&$e->var->name==='references'?'':$field($e->var); return $p===null?null:ltrim($p.'.'.$e->dim->value,'.'); }
    if($e instanceof Expr\Variable&&is_string($e->name)) return $vars[$e->name]??null; if($e instanceof Expr\Assign) return $field($e->expr); return null; };
  foreach ($nf->findInstanceOf($m->stmts??[],Expr\Assign::class) as $a) if($a->var instanceof Expr\Variable&&is_string($a->var->name)&&($f=$field($a->expr))!==null) $vars[$a->var->name]=$f;
  foreach ($nf->find($m->stmts??[],fn($n)=>true) as $n) { if(($f=$n instanceof Expr?$field($n):null)!==null) $d[$f]??=[];
    $pairs=[]; if($n instanceof Expr\BinaryOp\Identical||$n instanceof Expr\BinaryOp\NotIdentical) $pairs=[[$n->left,$lit($n->right)],[$n->right,$lit($n->left)]];
    if($n instanceof Expr\FuncCall&&$n->name instanceof Node\Name&&$n->name->getLast()==='in_array') { $h=$n->getArgs()[1]->value; $v=[]; foreach($h instanceof Expr\Array_?$h->items:[] as $i) $v=[...$v,...$lit($i->value)]; $pairs=[[$n->getArgs()[0]->value,$h instanceof Expr\Array_?$v:$lit($h)]]; }
    if($n instanceof Expr\Match_) foreach($n->arms as $arm) foreach($arm->conds??[] as $c) $pairs[]=[$n->cond,$lit($c)];
    foreach($pairs as [$e,$v]) if($v!==[]) { if(($f=$field($e))!==null) $d[$f]=array_values(array_unique([...$d[$f]??[],...$v],SORT_REGULAR)); else $unknown[$pp->prettyPrintExpr($e).' ~ '.json_encode($v)]=$m->name->name; } } }
ksort($d); foreach($d as $f=>$v) echo "$f: ",json_encode($v),"\n"; echo "--- not assigned:\n"; foreach($unknown as $u=>$w) echo "$w: $u\n"; file_put_contents(__DIR__.'/domain.json',json_encode($d));
