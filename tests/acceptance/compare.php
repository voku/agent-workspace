<?php
// Compares what agent-workspace decoded (--snapshot-json) with what the owner CLI printed for the same project.
// usage: php compare.php <snapshot.json> <board-summary.json> <board-render.json> <workflow-status.json>
// Prints one line per difference and exits 1 when there is any. The expected values are taken from the
// owner's documents only: lane order is the key order of laneCounts, cards are the owner's cards in the
// owner's order. Groups are compared per key; their order is Agent Loop's declared group order
// (WorkflowCoordinationProjector::GROUPS), then keys outside it in the order the owner printed them. The key
// order of the owner's JSON object is alphabetical (canonical JSON) and is not an order to present.

declare(strict_types=1);

if ($argc !== 5) {
    fwrite(STDERR, "usage: php compare.php <snapshot> <board-summary> <board-render> <workflow-status>\n");
    exit(2);
}

function load(string $path): array
{
    $doc = json_decode((string) file_get_contents($path), true, 512, JSON_BIGINT_AS_STRING);
    if (!is_array($doc)) {
        fwrite(STDERR, "compare.php: $path is not a JSON object\n");
        exit(2);
    }
    return $doc;
}

[$snap, $summary, $render, $status] = array_map('load', array_slice($argv, 1));
$diffs = [];
$same = function (string $what, mixed $expected, mixed $actual) use (&$diffs): void {
    if ($expected !== $actual) {
        $diffs[] = $what . ': owner ' . json_encode($expected, JSON_UNESCAPED_UNICODE)
            . ', agent-workspace ' . json_encode($actual, JSON_UNESCAPED_UNICODE);
    }
};

foreach (['board_summary', 'board_render', 'workflow_status'] as $source) {
    $same("source $source ok", true, $snap['sources'][$source]['ok'] ?? null);
    $same("source $source failure", null, $snap['sources'][$source]['failure'] ?? null);
}

// Board: lanes in the owner's order, then lanes that only cards name, in the order the cards name them.
$lanes = array_map('strval', array_keys($summary['laneCounts']));
foreach ($render['cards'] as $card) {
    if (!in_array($card['lane'], $lanes, true)) {
        $lanes[] = $card['lane'];
    }
}
$board = $snap['board'] ?? [];
$same('lane order', $lanes, array_column($board['lanes'] ?? [], 'lane'));
$same('project prefix', $summary['projectPrefix'], $board['project_prefix'] ?? null);
// An agent-kanban before 0.6.2 does not list the boards.
$same('boards', array_map(
    fn (array $b): array => ['id' => $b['id'], 'title' => $b['title'], 'project_prefix' => $b['projectPrefix'], 'default' => $b['default'], 'selected' => $b['selected']],
    $summary['boards'] ?? [],
), $board['boards'] ?? null);
$same('total cards', $summary['totalCards'], $board['total_cards'] ?? null);
$same('done count', $summary['doneCount'], $board['done_count'] ?? null);
// An agent-kanban before 0.6.3 does not say whether there is an archive.
$same('has archive', $summary['hasArchive'] ?? false, $board['has_archive'] ?? null);
$same('board generated at an owner time', true, is_string($board['generated_at'] ?? null));

// The group a card is shown with is the group of the owner's task with the same id, or none.
$groupOf = [];
foreach ($status['groups'] as $key => $tasks) {
    foreach ($tasks as $task) {
        $groupOf[$task['task_id']] = (string) $key;
    }
}

foreach ($board['lanes'] ?? [] as $lane) {
    $name = $lane['lane'];
    $inSummary = array_key_exists($name, $summary['laneCounts']);
    $same("lane $name in summary", $inSummary, $lane['in_summary']);
    $same("lane $name count", $inSummary ? $summary['laneCounts'][$name] : null, $lane['count']);
    $expected = [];
    foreach ($render['cards'] as $card) {
        if ($card['lane'] === $name) {
            $expected[] = [
                'id' => $card['id'],
                'title' => $card['title'],
                'lane' => $card['lane'],
                'status' => $card['status'],
                'priority' => $card['priority'],
                'assignee' => $card['assignee'],
                'claim_actor' => $card['claim']['actor'] ?? null,
                'revision' => $card['revision'],
                'workflow_group' => $groupOf[$card['id']] ?? null,
            ];
        }
    }
    $same("lane $name cards", $expected, $lane['cards']);
}
$shown = 0;
foreach ($board['lanes'] ?? [] as $lane) {
    $shown += count($lane['cards']);
}
$same('number of cards shown', count($render['cards']), $shown);

// Workflow: every owner group once, in the documented order, tasks in the owner's order, nothing renamed or regrouped.
$workflow = $snap['workflow'] ?? null;
if (!is_array($workflow)) {
    $diffs[] = 'workflow: agent-workspace has none';
} else {
    $ownerKeys = array_map('strval', array_keys($status['groups']));
    $declared = ['human_decision', 'runnable_or_repairable', 'blocked', 'completed', 'unknown'];
    $groupOrder = array_values(array_merge(array_intersect($declared, $ownerKeys), array_diff($ownerKeys, $declared)));
    $same('group order', $groupOrder, array_column($workflow['groups'], 'key'));
    foreach ($workflow['groups'] as $group) {
        $key = $group['key'];
        $tasks = $status['groups'][$key] ?? [];
        $same("group $key count", $status['counts'][$key] ?? null, $group['count']);
        // Findings are compared by what is shown of them; the owner may add keys of its own.
        $findings = fn (array $list): array => array_map(
            fn (array $f): array => ['code' => $f['code'], 'message' => $f['message'], 'owner' => $f['owner'] ?? ''],
            $list,
        );
        $expected = [];
        foreach ($tasks as $task) {
            $decision = $task['human_decision'] ?? null;
            $expected[] = [
                'run_id' => $task['run_id'] ?? null,
                'contract_revision' => $task['contract_revision'] ?? null,
                'lane' => $task['board']['lane'] ?? null,
                'claim_actor' => $task['claim']['actor'] ?? null,
                'sessions' => array_map(fn (array $s): array => ['session_id' => $s['session_id'], 'status' => $s['status']], $task['sessions'] ?? []),
                'blockers' => $findings($task['blockers'] ?? []),
                'disagreements' => $findings($task['disagreements'] ?? []),
                'decision_action' => $decision['action'] ?? null,
                'task_id' => $task['task_id'],
                'state' => $task['state'],
                'next_action_kind' => $task['next_action_kind'] ?? null,
                'next_action' => $task['next_action'] ?? null,
                'error' => $task['error'] ?? null,
                'decision_type' => $decision['type'] ?? null,
                'decision_lines' => $decision['brief']['lines'] ?? null,
                'decision_choices' => is_array($decision['brief']['choices'] ?? null)
                    ? array_map(fn (array $c): array => ['id' => $c['id'], 'label' => $c['label'], 'effect' => $c['effect']], $decision['brief']['choices'])
                    : null,
            ];
        }
        $actual = [];
        foreach ($group['tasks'] as $task) {
            $decision = $task['human_decision'] ?? null;
            $actual[] = [
                'run_id' => $task['run_id'] ?? null,
                'contract_revision' => $task['contract_revision'] ?? null,
                'lane' => $task['lane'] ?? null,
                'claim_actor' => $task['claim_actor'] ?? null,
                'sessions' => $task['sessions'] ?? null,
                'blockers' => $findings($task['blockers'] ?? []),
                'disagreements' => $findings($task['disagreements'] ?? []),
                'decision_action' => $decision['action'] ?? null,
                'task_id' => $task['task_id'],
                'state' => $task['state'],
                'next_action_kind' => $task['next_action_kind'] ?? null,
                'next_action' => $task['next_action'] ?? null,
                'error' => $task['error'] ?? null,
                'decision_type' => $decision['type'] ?? null,
                'decision_lines' => $decision['lines'] ?? null,
                'decision_choices' => $decision['choices'] ?? null,
            ];
        }
        $same("group $key tasks", $expected, $actual);
    }
    // The two reads are separate runs of the owner, so the time is only checked for being the owner's kind of value.
    $same('observed at an owner time', is_string($status['observed_at'] ?? null), is_string($workflow['observed_at'] ?? null));
    // What the views call the groups they know; a key outside this list is shown as it is.
    $labels = [
        'human_decision' => 'Needs you',
        'runnable_or_repairable' => 'Agent can continue',
        'blocked' => 'Blocked',
        'completed' => 'Completed',
        'unknown' => 'Unknown',
    ];
    foreach ($workflow['groups'] ?? [] as $group) {
        if (isset($labels[$group['key']])) {
            $same("group {$group['key']} label", $labels[$group['key']], $group['label']);
        }
    }
    // Two objects with the same members are the same source, whatever order the members were written in.
    $sorted = static fn (array $sources): array => array_map(static function (mixed $source): mixed {
        if (is_array($source)) {
            ksort($source);
        }
        return $source;
    }, $sources);
    $same('unreadable sources', $sorted($status['unreadable_sources'] ?? []), $sorted($workflow['unreadable_sources'] ?? []));
}

// The snapshot must not carry the commands of the decision choices: they are never shown or run.
$hasCommandKey = function (array $node) use (&$hasCommandKey): bool {
    foreach ($node as $key => $value) {
        if ($key === 'command' || (is_array($value) && $hasCommandKey($value))) {
            return true;
        }
    }
    return false;
};
if ($hasCommandKey($snap)) {
    $diffs[] = 'the snapshot contains a "command" key';
}

foreach ($diffs as $line) {
    echo "DIFF $line\n";
}
if ($diffs === []) {
    echo 'same: ' . count($lanes) . ' lanes, ' . $shown . ' cards, ' . count($status['groups']) . ' groups, '
        . count($groupOf) . " tasks\n";
}
exit($diffs === [] ? 0 : 1);
