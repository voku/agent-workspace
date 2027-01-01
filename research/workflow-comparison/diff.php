<?php
// Experiment J, step 5: old against changed evaluator on random inputs. diff.php <samples> <seed> [mutant ids…]; prints the first input that differs, made small.
declare(strict_types=1);
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use voku\AgentLoop\Run\RunPolicyEvaluator;
const D='/tmp/claude-0/s/784279712180/scratchpad/expJ';
$sha='sha256:'.str_repeat('a',64); $inv=['executable'=>'agent-loop','arguments'=>['x'],'template'=>false];
const MISSING="\0missing";
$F=[ // field => values; MISSING leaves it out. The first value is the healthy one.
 'session.state'=>['active','missing','done','dropped','invalid',MISSING],'session.session_id'=>['S-1','',MISSING],
 'contract.state'=>['approved','missing','candidate','rejected','invalid',MISSING],'contract.revision'=>[2,1,MISSING],'contract.run_revision'=>[2,1,3,null,MISSING],'contract.rejection_kind'=>[MISSING,'change_request','rejected'],'contract.rejected_by'=>[MISSING,'','Lars'],'contract.content_sha256'=>[$sha,'x',MISSING],
 'approval.state'=>['current','missing','invalid','unavailable',MISSING],'approval.delegated_approval'=>[MISSING,'available','no'],'approval.repair_action'=>[MISSING,'','agent-loop repair'],'approval.repair_invocation'=>[MISSING,$inv],'approval.action'=>[MISSING,'agent-loop a'],
 'recall.state'=>['compiled','missing','stale','invalid',MISSING],'recall.action'=>[MISSING,'agent-loop r'],
 'execution_contract.state'=>['ready','not_required','missing','pending_recall','invalid','stale','blocked','rejected',MISSING],'execution_contract.reason'=>[MISSING,'','why'],'execution_contract.minimum_contract_change'=>[MISSING,'','change it'],'execution_contract.owner'=>['agent-loop','',MISSING],'execution_contract.action'=>[MISSING,'agent-loop e'],
 'execution_plan.state'=>[MISSING,'missing_plan','prepared','invalid'],'execution_plan.profile'=>[MISSING,'','manual'],'execution_plan.stages'=>[MISSING,[],['implement','review'],['']],
 'execution_plan.pipeline'=>[MISSING,['state'=>'complete'],['state'=>'not_started'],['state'=>'in_progress'],['state'=>'waiting_for_attention','attention_id'=>'A-1'],['state'=>'waiting_for_attention','attention_id'=>'A 1'],['state'=>'waiting_for_attention'],['state'=>'other']],
 'interview.state'=>[MISSING,'awaiting_agent','questions_pending','awaiting_answers','unreadable','done'],'interview.reason'=>[MISSING,'why'],'interview.open_question_ids'=>[MISSING,[],['Q1']],'interview.open_developer_question_ids'=>[MISSING,[],['Q1']],
 'learning.state'=>['decided','missing','pending',MISSING],'learning.review_observations'=>[MISSING,[],[['id'=>'O1']]],'learning.action'=>[MISSING,'agent-loop l'],
 'retirement.state'=>[MISSING,'retired','none'],'retirement.scope'=>[MISSING,'contract','run'],'retirement.contract_revision'=>[MISSING,1,2],
 'closure.state'=>[MISSING,'closed','open'],'board.state'=>[MISSING,'archived_completed','active'],
 'review.state'=>['ok','warn','missing','invalid','stale','unacknowledged','fail',MISSING],'review.source'=>[['sha256'=>$sha],['sha256'=>'x'],MISSING],'review.owner'=>['agent-recall-compiler','',MISSING],'review.action'=>[MISSING,'agent-loop rv'],
 'verification.state'=>['ready','passed','accepted_risk','blocked','failed','pending_close','stale','invalid',MISSING],'verification.gate'=>[MISSING,'execution_review','validation','edit_verification','integrity','recall_outcomes','artifact_integrity',''],
 'verification.action'=>[MISSING,'','agent-loop v','agent-loop v <x>'],'verification.action_invocation'=>[MISSING,$inv],'verification.failure_detail'=>[MISSING,['complete'=>true,'text'=>'t'],['complete'=>false,'text'=>'t'],['complete'=>false,'text'=>''],['text'=>1]],
 'verification.host_work'=>[MISSING,['kind'=>'edit_residue','summary'=>'s'],['kind'=>'other','summary'=>'s'],['kind'=>'edit_residue']],'verification.learning_disposition'=>[MISSING,['review_observations'=>[]],['review_observations'=>[['id'=>'O1']]]],
 'verification.reason'=>[MISSING,'','why','independent review pipeline has not started','independent review pipeline is waiting for Attention'],'verification.recall_outcome_draft'=>[MISSING,'','draft.json'],'verification.repair_action'=>[MISSING,'','agent-loop fix'],'verification.repair_invocation'=>[MISSING,$inv],'verification.validation_failed'=>[MISSING,true,false],'verification.owner'=>['agent-loop','',MISSING],
];
$codes=['board.active_after_run_complete','board.backlog_with_governed_run','board.ready_with_governed_run','review.report_invalid','board.completed_without_governance_evidence','board.task_card_dropped','board.task_card_missing','board.task_card_archived_unattributed','board.task_card_paused','board.task_issue_inactive_remotely','board.task_issue_provider_failed','run.contract_revision_mismatch','other.code'];
$modes=['governed','governed','governed','ephemeral','planned'];
$build=function(array $c) use ($F): array { $r=[]; foreach($F as $f=>$v){ $x=$v[$c['f'][$f]??0]; if($x===MISSING) continue; [$a,$b]=explode('.',$f,2); $r[$a][$b]=$x; } return ['T-1',$c['m'],$r,$c['d']]; };
$dis=function() use($codes,$inv): array { $d=['code'=>$codes[mt_rand(0,count($codes)-1)],'owner'=>mt_rand(0,3)?'agent-loop':'agent-kanban','message'=>'m']; if(mt_rand(0,1)) $d['repair_action']=mt_rand(0,3)?'agent-loop rep':''; if(mt_rand(0,2)===0) $d['repair_invocation']=$inv; return $d; };
$names=array_keys($F);
$sample=function() use($F,$names,$modes,$dis): array { $c=['m'=>$modes[mt_rand(0,4)],'f'=>[],'d'=>[]]; if(mt_rand(0,1)) { $g=array_values(array_unique(array_map(fn($f)=>explode('.',$f)[0],$names))); shuffle($g); $g=array_slice($g,0,mt_rand(1,4)); foreach($names as $f) if(in_array(explode('.',$f)[0],$g,true)) $c['f'][$f]=mt_rand(0,count($F[$f])-1); } $k=mt_rand(0,9)===0?count($names):mt_rand(1,8); for($i=0;$i<$k;$i++){ $f=$names[mt_rand(0,count($names)-1)]; $c['f'][$f]=mt_rand(0,count($F[$f])-1);} if(mt_rand(0,3)===0) for($i=mt_rand(1,2);$i>0;$i--) $c['d'][]=$dis(); return $c; };
$run=function(object $e,array $in): string { try { $r=serialize((array)$e->evaluate(...$in)); } catch(Throwable $t) { $r='throws '.$t::class; } try { return $r.'|'.serialize((fn()=>$this->pendingAttentionId($in[2]))->call($e)); } catch(Throwable $t) { return $r.'|throws'; } };
if (realpath($argv[0])!==realpath(__FILE__)) return;
[$_, $N, $seed]=$argv; $ids=array_slice($argv,3); if($ids===['-']) $ids=array_filter(array_map('trim',file('php://stdin')));
mt_srand((int)$seed); $old=new RunPolicyEvaluator; $t=microtime(true); $in=$want=$cs=[]; for($i=0;$i<$N;$i++){ $cs[]=$c=$sample(); $in[]=$x=$build($c); $want[]=md5($run($old,$x),true); }
fprintf(STDERR,"%d inputs, %d different answers, %.1f s\n",$N,count(array_unique($want)),microtime(true)-$t);
foreach($ids as $id){ $cls='M'.preg_replace('/\W/','',$id); $src=str_replace('final readonly class RunPolicyEvaluator','final readonly class '.$cls,file_get_contents(D."/mut/$id.php"),$n); if($n!==1) exit("bad $id\n"); eval(substr($src,5)); $q='voku\AgentLoop\Run\\'.$cls; $e=new $q; $hits=0;$first=null; $t=microtime(true);
 foreach($in as $i=>$x) if(md5($run($e,$x),true)!==$want[$i]) { $hits++; $first??=$i; if($hits>=20) break; }
 if($first===null){ echo json_encode([$id,'same']),"\n"; continue; }
 $c=$cs[$first]; $ms=round(1000*(microtime(true)-$t)); do { $ch=false; foreach(array_keys($c['f']) as $f){ $b=$c; unset($b['f'][$f]); if($run($old,$y=$build($b))!==$run($e,$y)){$c=$b;$ch=true;} } foreach(array_keys($c['d']) as $k){ $b=$c; unset($b['d'][$k]); $b['d']=array_values($b['d']); if($run($old,$y=$build($b))!==$run($e,$y)){$c=$b;$ch=true;break;} } } while($ch);
 $show=[]; foreach($c['f'] as $f=>$v) if($v!==0) $show[$f]=$F[$f][$v]===MISSING?'(missing)':$F[$f][$v]; $y=$build($c); $p=fn($o)=>(function() use($o,$y){ try{$r=$o->evaluate(...$y); return [$r->state??null,$r->nextAction,$r->nextActionKind??null];}catch(Throwable $t){return ['throws '.$t->getMessage()];}})();
 echo json_encode([$id,'differs','after'=>$first+1,'ms'=>$ms,'mode'=>$c['m'],'input'=>$show,'disagreements'=>array_column($c['d'],'code'),'old'=>$p($old),'new'=>$p($e)],JSON_UNESCAPED_SLASHES),"\n"; }
