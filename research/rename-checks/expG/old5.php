<?php // old5.php: the renames of 5 types that the planner before #297 breaks, from table-h2.ser
ini_set('memory_limit','8G'); $t=unserialize(file_get_contents('table-h2.ser')); $k=array_values(array_filter(array_keys($t['broken']['old']),fn($x)=>$t['rows'][$x]['n']===5)); file_put_contents('keep/before297-5-broken.json',json_encode($k)); echo count($k)," broken with 5 types\n";
