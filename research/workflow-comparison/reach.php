<?php
// Experiment J, step 1b, generous: a call of agent-loop's own code is fine if that code is self-contained too (unknown receivers by name).
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use PhpParser\{Node,NodeFinder,ParserFactory}; use PhpParser\Node\{Expr,Stmt};
$nf=new NodeFinder; $parser=(new ParserFactory)->createForHostVersion(); $at=json_decode(file_get_contents(__DIR__.'/atoms.json'),true); $n=array_column($at,'n','f');
$io='/^(file_|f(open|read|write|gets|close|puts|flush|lock|stat)|stream_|is_(file|dir|link|readable|writable|executable)|mkdir|rmdir|unlink|rename|copy|touch|chmod|glob|scandir|opendir|readdir|realpath|readlink|symlink|tempnam|sys_get|proc_|exec|shell_|passthru|system|getenv|putenv|time$|microtime|hrtime|date|gmdate|random_|uniqid|mt_rand|rand$|getcwd|chdir|posix_|curl_|usleep|sleep|echo|print|ob_|ini_|set_|register_|disk_|filesize|filemtime|fileperms|stat$|lstat|clearstatcache|opcache|hash_file|sha1_file|md5_file|getmypid|gethostname|call_user|func_get|spl_autoload|class_exists|extension_loaded|function_exists|defined|php_)/i';
$m=[]; $by=[];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/home/user/agent-workspace/packages/agent-loop/src',FilesystemIterator::SKIP_DOTS)) as $f) { if($f->getExtension()!=='php') continue;
 $rel=substr((string)$f,strlen('/home/user/agent-workspace/packages/agent-loop/src/')); $cls=$f->getBasename('.php');
 foreach ($nf->findInstanceOf($parser->parse(file_get_contents((string)$f)),Stmt\ClassMethod::class) as $x) { if(!$x->stmts) continue; $k="$rel::{$x->name}"; $bad=false; $calls=[];
  if ($nf->findFirst($x->stmts,fn($q)=>$q instanceof Stmt\Echo_||$q instanceof Expr\Include_||$q instanceof Expr\ShellExec)) $bad=true;
  foreach ($nf->find($x->stmts,fn($q)=>$q instanceof Expr\CallLike) as $c) {
   if ($c instanceof Expr\FuncCall) { if(!$c->name instanceof Node\Name) {$bad=true;continue;} if(preg_match($io,$c->name->getLast())) $bad=true; }
   elseif ($c instanceof Expr\New_) { if($c->class instanceof Node\Name) $calls[]=[$c->class->getLast(),'__construct']; }
   elseif ($c->name instanceof Node\Identifier) { $o=$c instanceof Expr\StaticCall&&$c->class instanceof Node\Name&&!$c->class->isSpecialClassName()?$c->class->getLast():(($c instanceof Expr\StaticCall||($c->var instanceof Expr\Variable&&$c->var->name==='this'))?$cls:null); $calls[]=[$o,$c->name->toLowerString()]; }
   else $bad=true; }
  $m[$k]=[$bad,$calls]; $by[strtolower("$cls::{$x->name}")][]=$k; $by[strtolower("*::{$x->name}")][]=$k; } }
$impure=array_map(fn($v)=>$v[0],$m);
do { $ch=false; foreach ($m as $k=>[$b,$cs]) { if($impure[$k]) continue; foreach ($cs as [$o,$name]) { $t=$by[strtolower(($o??'*')."::$name")]??null;
  if ($t===null) { if($name!=='__construct'&&!in_array($name,['from','tryfrom','cases','getmessage','format','__tostring','count'],true)) {$impure[$k]=$ch=true; break;} continue; }
  foreach ($t as $q) if($impure[$q]) {$impure[$k]=$ch=true; break 2;} } } } while($ch);
$T=array_sum($n); $sum=0;$c=0;$mx=[]; foreach ($n as $k=>$v) if(isset($impure[$k])&&!$impure[$k]) {$sum+=$v;$c++;$mx[$k]=$v;} arsort($mx);
printf("generous: %d of %d methods with conditions, %d of %d conditions (%.0f%%)\n",$c,count($n),$sum,$T,100*$sum/$T); foreach (array_slice($mx,0,12) as $k=>$v) echo "  $v: $k\n"; file_put_contents(__DIR__.'/pure.json',json_encode($mx));
