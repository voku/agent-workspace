<?php

declare(strict_types=1);

// The launcher and staging both run this with the candidate's actual PHP options.
// No project code, filesystem writes, external services or shell commands are needed.
$check = 'CLI and PHP version';
try {
    if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 90000) {
        throw new RuntimeException('Unsupported PHP CLI');
    }

    $check = 'locked Composer platform requirements';
    require $argv[1];

    $check = 'JSON and UTF-8';
    $sample = ['text' => 'Grüße'];
    if (json_decode(json_encode($sample, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR) !== $sample
        || !extension_loaded('mbstring')
        || mb_strlen($sample['text'], 'UTF-8') !== 5) {
        throw new RuntimeException('JSON or Unicode round trip failed');
    }

    $check = 'PDO SQLite';
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE probe (value TEXT NOT NULL)');
    $insert = $db->prepare('INSERT INTO probe VALUES (?)');
    $insert->execute([$sample['text']]);
    if ($db->query('SELECT value FROM probe')->fetchColumn() !== $sample['text']) {
        throw new RuntimeException('SQLite round trip failed');
    }

    $check = 'PHP tokenizer';
    $tokens = token_get_all('<?php return 1;');
    if (!isset($tokens[1][0]) || $tokens[1][0] !== T_RETURN) {
        throw new RuntimeException('Tokenizer did not return expected token');
    }

    $check = 'subprocess execution';
    // Agent Loop launches processes through proc_open. Exercise the API and exit
    // status, rather than assuming function_exists means a child can actually start.
    $process = proc_open(
        [PHP_BINARY, '-n', '-r', 'echo "workspace-child";'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start child PHP');
    }
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($process) !== 0 || $output !== 'workspace-child') {
        throw new RuntimeException('Subprocess round trip failed');
    }
} catch (Throwable $failure) {
    fwrite(STDERR, "agent-workspace: PHP capability failed: $check\n");
    exit(1);
}

echo 'agent-workspace-runtime-ok', PHP_EOL;
