<?php
/** Runtime recorder: per (test, method, input) the set of outcomes and the methods called inside. */
final class AbTrace {
    private static array $rec = []; private static array $stack = []; private static string $test = '-'; private static array $n = []; private static array $names = []; private static ?string $re = null; private static int $b = 0; private static bool $on = false;
    public static function in(string $id, ?object $self, array $args): array {
        if (!self::$stack) { self::$test = self::test(); if (!self::$on) { self::$on = true; register_shutdown_function(self::flush(...)); } } else self::$stack[count(self::$stack) - 1][1][$id] = true;
        $c = self::$n[self::$test][$id] = (self::$n[self::$test][$id] ?? 0) + 1;
        $k = $c <= 60 ? self::$test . "\t" . $id . "\t" . self::h([$self, $args]) : null; self::$stack[] = [$k, []]; return [count(self::$stack), $self];
    }
    public static function out(array $h, mixed $v, array $refs = []): mixed { self::done($h, fn () => 'r' . self::h([$v, $h[1], $refs])); return $v; }
    public static function ex(array $h, \Throwable $e): \Throwable { self::done($h, fn () => 'x' . self::h([$e::class, $e->getMessage(), $e->getCode(), $h[1]])); return $e; }
    private static function done(array $h, callable $o): void {
        if (count(self::$stack) < $h[0]) return; while (count(self::$stack) > $h[0]) array_pop(self::$stack); [$k, $kids] = array_pop(self::$stack); if ($k === null) return;
        $r = &self::$rec[$k]; $r['o'][$o()] = true; $r['k'] = ($r['k'] ?? []) + $kids;
    }
    private static function test(): string { if (!class_exists(\PHPUnit\Framework\TestCase::class, false)) return 'sub'; foreach (debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS) as $f) if (($f['object'] ?? null) instanceof \PHPUnit\Framework\TestCase) return $f['object']::class . '::' . $f['object']->nameWithDataSet(); return 'none'; }
    private static function s(string $s): string { self::$re ??= '~(' . preg_quote(getenv('AB_ROOT') ?: '/nope', '~') . '/\.tmp|' . preg_quote(rtrim(sys_get_temp_dir(), '/'), '~') . ')/[^/\s"\'\\\\:]+~'; $s = preg_replace(self::$re, 'TMP', $s) ?? $s; return str_replace(getenv('AB_ROOT') ?: '/nope', 'ROOT', $s); }
    private static function h(mixed $v): string { self::$b = 1500; return substr(md5(self::d($v, 0)), 0, 14); }
    private static function d(mixed $v, int $l): string {
        if (--self::$b < 0) return '…'; if (is_string($v)) return 's' . (strlen($v) > 20000 ? md5(self::s(substr($v, 0, 200000))) : self::s($v)); if ($v === null || is_scalar($v)) return var_export($v, true);
        if (is_array($v)) { if ($l > 9) return 'a' . count($v); $o = '['; foreach ($v as $k => $x) { if (self::$b < 0) break; $o .= (is_string($k) ? self::s($k) : $k) . '=>' . self::d($x, $l + 1) . ','; } return $o . ']' . count($v); }
        if ($v instanceof \UnitEnum) return $v::class . '::' . $v->name; if ($v instanceof \Closure) return 'fn'; if (is_resource($v)) return 'res'; if ($v instanceof \SplFileInfo) return 'file' . self::s($v->getPathname());
        $c = $v::class; if ($l > 9 || !(str_starts_with($c, 'voku\\AgentMap\\') || $v instanceof \stdClass)) return str_contains($c, '@anonymous') ? 'anon' : $c;
        $o = $c . '{'; foreach ((array) $v as $k => $x) $o .= $k . '=' . self::d($x, $l + 1) . ';'; return $o . '}';
    }
    public static function flush(): void { $d = getenv('AB_OUT'); if (!$d || !self::$rec) return; $f = fopen($d . '/' . getmypid() . '.' . hrtime(true) . '.tsv', 'w'); foreach (self::$rec as $k => $r) fwrite($f, $k . "\t" . implode(',', array_keys($r['o'])) . "\t" . implode(',', array_keys($r['k'])) . "\n"); fclose($f); self::$rec = []; }
}
