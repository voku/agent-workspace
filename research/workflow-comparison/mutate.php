<?php
// Experiment J, step 3: one faulty version of a class per elementary condition (negated) and per && / || (swapped)
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use PhpParser\{Node,NodeFinder,ParserFactory}; use PhpParser\Node\{Expr,Stmt};
[$_, $file, $out]=$argv; $src=file_get_contents($file); $nf=new NodeFinder; $ast=(new ParserFactory)->createForHostVersion()->parse($src);
$leaf=function(Node $e) use (&$leaf): array { if($e instanceof Expr\BinaryOp\BooleanAnd||$e instanceof Expr\BinaryOp\BooleanOr) return [...$leaf($e->left),...$leaf($e->right)]; if($e instanceof Expr\BooleanNot) return $leaf($e->expr); return [$e]; };
$edits=[]; $n=0; $list=[];
foreach ($nf->findInstanceOf($ast,Stmt\ClassMethod::class) as $m) foreach ($nf->find($m->stmts??[],fn($x)=>true) as $x) {
  $c=match(true){$x instanceof Stmt\If_,$x instanceof Stmt\ElseIf_,$x instanceof Expr\Ternary=>[$x->cond],$x instanceof Expr\BinaryOp\BooleanAnd,$x instanceof Expr\BinaryOp\BooleanOr=>[$x],$x instanceof Stmt\Return_&&$x->expr instanceof Expr\BinaryOp=>[$x->expr],default=>[]};
  if ($x instanceof Expr\Match_&&$x->cond instanceof Expr\ConstFetch) foreach($x->arms as $a) foreach($a->conds??[] as $k) $c[]=$k;
  foreach ($c as $e) foreach ($leaf($e) as $l) { if ($l instanceof Expr\BinaryOp&&!preg_match('/Identical|Equal|Greater|Smaller/',$l::class)) continue; $a=$l->getStartFilePos();$b=$l->getEndFilePos()+1; $edits["$a-$b"]=[$a,$b,'!('.substr($src,$a,$b-$a).')',$m->name->toString(),$l->getStartLine()]; }
  if ($x instanceof Expr\BinaryOp\BooleanAnd||$x instanceof Expr\BinaryOp\BooleanOr) { $a=$x->left->getEndFilePos()+1;$b=$x->right->getStartFilePos(); $g=substr($src,$a,$b-$a); $and=$x instanceof Expr\BinaryOp\BooleanAnd; $s=$x->getStartFilePos();$t=$x->getEndFilePos()+1;
    $edits["op$a"]=[$s,$t,'(('.substr($src,$s,$a-$s).')'.($and?preg_replace('/&&/','||',$g,1):preg_replace('/\|\|/','&&',$g,1)).'('.substr($src,$b,$t-$b).'))',$m->name->toString(),$x->getStartLine()]; } }
$bn=basename($file,'.php'); foreach ($edits as [$a,$b,$new,$m,$line]) { $id=sprintf('%s-%03d',$bn,$n++); file_put_contents("$out/$id.php",substr($src,0,$a).$new.substr($src,$b)); $list[]="$id\t$m\t$line\t".preg_replace('/\s+/',' ',substr($new,0,150)); }
file_put_contents("$out/$bn.tsv",implode("\n",$list)."\n"); echo "$n faulty versions of $bn\n";
