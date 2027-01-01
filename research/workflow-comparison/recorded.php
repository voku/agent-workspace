<?php
// Experiment J, step 6: can any test of the whole suite notice a faulty version? Compares it with the real one on every input that the suite gives the evaluator.
declare(strict_types=1);
$argv=['x','0','0']; require __DIR__.'/diff2.php'; use voku\AgentLoop\Run\RunPolicyEvaluator;
$in=[]; foreach(glob(D.'/inputs/*') as $f) { $x=@unserialize(base64_decode(file_get_contents($f))); if(is_array($x)) $in[]=$x; }
$old=new RunPolicyEvaluator; $want=array_map(fn($x)=>md5($run($old,$x)),$in); fprintf(STDERR,"%d recorded inputs, %d different answers\n",count($in),count(array_unique($want)));
foreach(array_filter(array_map('trim',file(D.'/ids.txt'))) as $id){ $cls='M'.preg_replace('/\W/','',$id); eval(substr(str_replace('final readonly class RunPolicyEvaluator','final readonly class '.$cls,file_get_contents(D."/mut/$id.php")),5)); $q='voku\AgentLoop\Run\\'.$cls; $e=new $q; $h=0; foreach($in as $i=>$x) if(md5($run($e,$x))!==$want[$i]) {$h++;} echo "$id\t$h\n"; }
