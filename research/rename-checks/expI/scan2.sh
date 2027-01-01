until grep -q finished log/timing.txt; do sleep 3; done
P=/home/user/agent-workspace/packages; uptime > log/scan2.txt; php scan.php $P/agent-ui $P/agent-loop-runner $P/agent-loop /home/user/agent-workspace /home/user/carbonphp/carbon /home/user/doctrine/orm /home/user/seldaek/monolog >> log/scan2.txt 2>&1; echo finished >> log/scan2.txt
