<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';

/** @return array<string, array{version?: string}> */
function packages(): array
{
    return json_decode((string) file_get_contents(ROOT . '/repos.json'), true, 512, JSON_THROW_ON_ERROR)['packages'];
}

function packageDir(string $name): string
{
    return realpath(ROOT . '/packages') . '/' . $name;
}

/** @return array<string, mixed> */
function manifest(string $name): array
{
    return json_decode((string) file_get_contents(packageDir($name) . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
}

function git(string $name, string $args): string
{
    return trim((string) shell_exec('git -C ' . escapeshellarg(packageDir($name)) . ' ' . $args . ' 2>/dev/null'));
}

/** Highest stable semver tag; "ui-0.18.13"-style legacy tags are ignored. */
function latestTag(string $name): string
{
    $tags = preg_grep('/^v?\d+\.\d+\.\d+$/', explode("\n", git($name, 'tag --merged HEAD'))) ?: [];
    usort($tags, static fn (string $a, string $b): int => version_compare(ltrim($a, 'v'), ltrim($b, 'v')));

    return (string) end($tags);
}

/** Version the local checkout poses as: "version" from repos.json, else the latest tag. */
function localVersion(string $name): string
{
    return packages()[$name]['version'] ?? ltrim(latestTag($name), 'v');
}

/** @return array<string, string> workspace package => constraint */
function localRequires(string $name, bool $dev = true): array
{
    $m = manifest($name);
    $out = [];
    foreach (($m['require'] ?? []) + ($dev ? $m['require-dev'] ?? [] : []) as $dep => $constraint) {
        $short = substr($dep, 5);
        if (str_starts_with($dep, 'voku/') && isset(packages()[$short])) {
            $out[$short] = $constraint;
        }
    }

    return $out;
}

/** @return list<string> dependencies first */
function topoOrder(): array
{
    $seen = [];
    $visit = static function (string $n) use (&$visit, &$seen): void {
        if (isset($seen[$n])) {
            return;
        }
        foreach (array_keys(localRequires($n)) as $d) {
            $visit($d);
        }
        $seen[$n] = true;
    };
    array_map($visit, array_keys(packages()));

    return array_keys($seen);
}

/** @param list<string> $names @return list<string> the packages plus all transitive dependents, in order */
function affected(array $names): array
{
    $hit = array_fill_keys($names, true);
    foreach (topoOrder() as $n) {
        if (array_intersect_key(localRequires($n), $hit) !== []) {
            $hit[$n] = true;
        }
    }

    return array_values(array_filter(topoOrder(), static fn (string $n): bool => isset($hit[$n])));
}
