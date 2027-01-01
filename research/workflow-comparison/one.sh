#!/bin/bash
# one.sh <mutant.php> <label> <phpunit args…>: killed or survived
S=/tmp/claude-0/s/784279712180/scratchpad/expJ; M=$1; L=$2; shift 2; id=$(basename $M .php)
export PHP_INI_SCAN_DIR=":$S/ini" EXPJ_MUTANT=$M GIT_CONFIG_GLOBAL=$S/../ci/gitconfig GIT_CONFIG_NOSYSTEM=1 AGENT_MAP_REQUIRE_TYPESCRIPT=1
cd /home/user/agent-workspace/packages/agent-loop; timeout 300 vendor/bin/phpunit --no-progress --do-not-cache-result --stop-on-defect "$@" > $S/res/$id.$L.log 2>&1; e=$?
echo -e "$id\t$L\t$([ $e = 0 ] && echo survived || echo killed)\t$e" >> $S/res/$L.tsv
