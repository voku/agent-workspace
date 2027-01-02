#!/bin/bash
# The whole trial in one go: bash outdated_evidence.sh <empty directory>
# A task passes its test, another branch is merged in and breaks that test, the task is closed.
set -u; HERE=$(cd "$(dirname "$0")" && pwd); cd "$1" || exit 1; export COMPOSER_ALLOW_SUPERUSER=1; L=vendor/bin/agent-loop; show() { python3 -I "$HERE/outdated_evidence_show.py"; }
mkdir -p src tests; echo '{"name":"x/y","version":"1.0.0","require-dev":{"voku/agent-loop":"0.29.13"}}' > composer.json; composer install -q --no-interaction
T='<?php declare(strict_types=1); foreach (glob(__DIR__ . "/../src/*.php") ?: [] as $f) { require_once $f; } function same(mixed $a, mixed $b): void { if ($a !== $b) { echo "expected ", var_export($a, true), " got ", var_export($b, true), PHP_EOL; exit(1); } }'
printf '<?php declare(strict_types=1);\nfinal class Price { public static function net(int $cents, bool $withTax = false): int { return $withTax ? intdiv($cents * 119, 100) : $cents; } }\n' > src/Price.php
printf '<?php declare(strict_types=1);\nfinal class Export { public function row(int $cents): string { return "x"; } }\n' > src/Export.php
printf '%s\nsame("x", (new Export())->row(100));\n' "$T" > tests/export.php
printf '/vendor/\n/.agent-loop/*\n!/.agent-loop/init.json\n' > .gitignore
git init -q -b main; git config user.name t; git config user.email t@example.invalid; git add -A; git commit -qm base
git checkout -q -b other; sed -i 's/withTax = false/withTax = true/' src/Price.php; git commit -qam "Price with tax by default"; git checkout -q main; git checkout -q -b task
$L workflow plan EXP-1 --by dev --file src/Export.php --file tests/export.php --goal "Export the net price." --validation "php tests/export.php" > /dev/null 2>&1
$L workflow approve EXP-1 --by dev --revision 1 > /dev/null 2>&1; $L workflow execution-profile EXP-1 --profile manual --by dev > /dev/null 2>&1; $L enter EXP-1 --format=json 2>&1 | show
printf '<?php declare(strict_types=1);\nfinal class Export { public function row(int $cents): string { return "net;" . Price::net($cents); } }\n' > src/Export.php
sed -i 's/same("x", .*/same("net;100", (new Export())->row(100));/' tests/export.php
php tests/export.php; echo "the test before the merge: exit $?"; echo "--- finish"; $L finish EXP-1 --format=json 2>&1 | show
git commit -qam "Export the net price"; git merge -q --no-edit other; php tests/export.php; echo "the test after the merge: exit $?"
echo "--- finish again"; $L finish EXP-1 --format=json 2>&1 | tee last.json | show
S=$(grep -o 'sha256:[0-9a-f]\{64\}' last.json | head -1)
echo "--- finish with the review acknowledged"; $L finish EXP-1 --reviewed-report-sha256 "$S" --learning no_durable_learning --learning-reason trial --by dev --format=json 2>&1 | show
php tests/export.php; echo "the test after the close: exit $?"
