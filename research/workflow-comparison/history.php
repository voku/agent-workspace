<?php
// Experiment J, step 2: how many real changes of a method could a solver have compared?
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use PhpParser\{Node,NodeFinder,ParserFactory}; use PhpParser\Node\{Expr,Stmt};
chdir('/home/user/agent-workspace/packages/agent-loop');
$parser=(new ParserFactory)->createForHostVersion(); $nf=new NodeFinder; $pp=new PhpParser\PrettyPrinter\Standard;
$pure=array_flip(['count','in_array','is_string','is_array','is_int','is_bool','is_null','trim','strtolower','str_starts_with','str_ends_with','str_contains','array_key_exists','array_keys','array_values','array_filter','array_map','sprintf','implode','explode','strlen','max','min','array_merge','array_unique','array_diff','array_intersect','array_is_list','array_any','array_all','ctype_digit','preg_match','substr','sort','usort','strcmp','array_slice','iterator_to_array','array_find','array_column','ltrim','rtrim','str_replace']);
$methods=function(string $src) use ($parser,$nf,$pp,$pure): array { $o=[]; try{$ast=$parser->parse($src);}catch(Throwable){return [];}
  foreach ($nf->findInstanceOf($ast,Stmt\ClassMethod::class) as $m) { if(!$m->stmts) continue;
    $self=true; foreach ($nf->find($m->stmts,fn($n)=>$n instanceof Expr\CallLike) as $c) if(!($c instanceof Expr\New_)&&!($c instanceof Expr\FuncCall&&$c->name instanceof Node\Name&&isset($pure[strtolower($c->name->getLast())]))) {$self=false;break;}
    $cond=(bool)$nf->findFirst($m->stmts,fn($n)=>$n instanceof Stmt\If_||$n instanceof Expr\Match_||$n instanceof Expr\Ternary||$n instanceof Expr\BinaryOp\BooleanAnd||$n instanceof Expr\BinaryOp\BooleanOr);
    foreach ($nf->find($m->stmts,fn($n)=>true) as $n) $n->setAttribute('comments',[]);
    $o[$m->name->toString()]=[$pp->prettyPrint($m->stmts),$self,$cond]; } return $o; };
$commits=array_slice(array_filter(explode("\n",shell_exec('git log --no-merges --format=%H origin/main -- src'))),0,(int)$argv[1]);
$p=proc_open(['git','cat-file','--batch'],[['pipe','r'],['pipe','w']],$io);
$get=function(string $o) use ($io): string { fwrite($io[0],"$o\n"); $h=explode(' ',trim(fgets($io[1]))); if(!isset($h[2])) return ''; $s=stream_get_contents($io[1],(int)$h[2]); fgetc($io[1]); return $s; };
$n=['commits'=>0,'changed'=>0,'cond'=>0,'self'=>0]; $with=0; $list=[];
foreach ($commits as $c) { $n['commits']++; $hit=false;
  foreach (array_filter(explode("\n",shell_exec("git diff-tree -r --diff-filter=M --name-only --no-commit-id $c -- src"))) as $f) { if(!str_ends_with($f,'.php')) continue;
    $a=$methods($get("$c^:$f")); $b=$methods($get("$c:$f"));
    foreach ($b as $k=>[$t,$s,$q]) { if(!isset($a[$k])||$a[$k][0]===$t) continue; $n['changed']++; if(!$q&&!$a[$k][2]) continue; $n['cond']++; if($s&&$a[$k][1]) {$n['self']++; $hit=true; $list[]=substr($c,0,8)." $f::$k";} } }
  $with+=$hit; }
echo json_encode($n),", commits with a comparable change: $with\n"; file_put_contents('/tmp/claude-0/s/784279712180/scratchpad/expJ/history.txt',implode("\n",$list)); echo implode("\n",array_slice($list,0,14)),"\n";
