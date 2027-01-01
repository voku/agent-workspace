#!/bin/bash
S=/tmp/claude-0/s/784279712180/scratchpad/expJ; cd $S/wt; export GIT_CONFIG_GLOBAL=$S/../ci/gitconfig GIT_CONFIG_NOSYSTEM=1 AGENT_MAP_REQUIRE_TYPESCRIPT=1 COMPOSER_PROCESS_TIMEOUT=0 COMPOSER_ALLOW_SUPERUSER=1
t=$(date +%s); vendor/bin/paratest --functional --processes=8 > $S/record.log 2>&1; echo "exit $? after $(( $(date +%s)-t )) s" > $S/record.txt
