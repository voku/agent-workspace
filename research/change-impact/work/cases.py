import json,subprocess,os,sys
C=[ # name, expected proven?, old body members, new body members, method checked
('comment+rename',1,'public function a(int $x): int { $y = $x + 1; return $y; }','public function a(int $z): int { /* hi */ $q = $z + 1; return $q; }','a'),
('early return',1,'public function a(?string $x): int { if ($x !== null) { return strlen($x); } else { return 0; } }','public function a(?string $x): int { if ($x === null) { return 0; } return strlen($x); }','a'),
('extract helper',1,'public function a(array $x): string { if (count($x) > 3) { return implode(",", $x); } return ""; }','public function a(array $x): string { if ($this->big($x)) { return implode(",", $x); } return ""; } private function big(array $l): bool { return 3 < count($l); }','a'),
('constant for literal',1,'public function a(int $x): bool { return $x > 40; }','private const M = 40; public function a(int $x): bool { return $x > self::M; }','a'),
('changed constant value',0,'private const M = 40; public function a(int $x): bool { return $x > self::M; }','private const M = 41; public function a(int $x): bool { return $x > self::M; }','a'),
('loop temp',1,'public function a(array $x): array { $o = []; foreach ($x as $v) { $o[] = trim($v); } return $o; }','public function a(array $x): array { $o = []; foreach ($x as $v) { $t = trim($v); $o[] = $t; } return $o; }','a'),
('loop changed',0,'public function a(array $x): array { $o = []; foreach ($x as $v) { $o[] = trim($v); } return $o; }','public function a(array $x): array { $o = []; foreach ($x as $v) { $o[] = rtrim($v); } return $o; }','a'),
('loop break added',0,'public function a(array $x): array { $o = []; foreach ($x as $v) { $o[] = $v; } return $o; }','public function a(array $x): array { $o = []; foreach ($x as $v) { $o[] = $v; if ($v === 1) { break; } } return $o; }','a'),
('loop return vs helper return',0,'public function a(array $x): int { foreach ($x as $v) { if ($v) { return 1; } } return 2; }','public function a(array $x): int { $this->h($x); return 2; } private function h(array $x): int { foreach ($x as $v) { if ($v) { return 1; } } return 2; }','a'),
('condition 17',0,'public function a(array $c): bool { return '+' && '.join(f'$c[{i}]' for i in range(1,31))+'; }','public function a(array $c): bool { return '+' && '.join(f'$c[{i}]' for i in range(1,31) if i!=17)+'; }','a'),
('conditions as guard chain',1,'public function a(bool $p, bool $q, bool $r): bool { return $p && $q && $r; }','public function a(bool $p, bool $q, bool $r): bool { if (!$p) { return false; } if (!$q) { return false; } return $r ? true : false; }','a'),
('side effects reordered',0,'public function a(string $f): void { file_put_contents($f, "a"); unlink($f); }','public function a(string $f): void { unlink($f); file_put_contents($f, "a"); }','a'),
('exception message',0,'public function a(int $x): int { if ($x < 0) { throw new \\RuntimeException("a"); } return $x; }','public function a(int $x): int { if ($x < 0) { throw new \\RuntimeException("b"); } return $x; }','a'),
('state write dropped',0,'private int $n = 0; public function a(): void { $this->n = 1; }','private int $n = 0; public function a(): void { }','a'),
('new optional param, method itself',0,'public function b(): int { return $this->a(1); } private function a(int $x): int { return $x; }','public function b(): int { return $this->a(1); } private function a(int $x, bool $n = false): int { if ($n) { return -$x; } return $x; }','a'),
('new optional param, caller',1,'public function b(): int { return $this->a(1); } private function a(int $x): int { return $x; }','public function b(): int { return $this->a(1); } private function a(int $x, bool $n = false): int { if ($n) { return -$x; } return $x; }','b'),
('caller avoids the changed branch',1,'public function b(): string { return $this->a("x"); } private function a(?string $x): string { if ($x === null) { return "none"; } return $x; }','public function b(): string { return $this->a("x"); } private function a(?string $x): string { if ($x === null) { return "-"; } return $x; }','b'),
('caller hits the changed branch',0,'public function b(?string $q): string { return $this->a($q); } private function a(?string $x): string { if ($x === null) { return "none"; } return $x; }','public function b(?string $q): string { return $this->a($q); } private function a(?string $x): string { if ($x === null) { return "-"; } return $x; }','b'),
('missing key now guarded',0,'public function a(array $x): mixed { return $x["k"]; }','public function a(array $x): mixed { return $x["k"] ?? null; }','a'),
('continue inside try',0,'public function a(array $x): int { $n = 0; foreach ($x as $v) { try { f($v); } catch (\\Exception) { continue; } $n++; } return $n; }','public function a(array $x): int { $n = 0; foreach ($x as $v) { try { f($v); } catch (\\Exception) { } $n++; } return $n; }','a'),
('strict vs loose',0,'public function a(mixed $x): bool { return $x === 0; }','public function a(mixed $x): bool { return $x == 0; }','a'),
('dropped call that may throw',0,'public function a(string $x): int { json_decode($x, flags: JSON_THROW_ON_ERROR); return 1; }','public function a(string $x): int { return 1; }','a'),
('static target inherited',0,'public function a(): int { return Kid::z(); }','public function a(): int { return Kid::z(); }','a'),
('callable reference',1,'public function b(bool $f, int $x): int { return $f ? $this->p($x) : $this->q($x); } public function p(int $x): int { return $x; } public function q(int $x): int { return 0; }','public function b(bool $f, int $x): int { $c = $f ? $this->p(...) : $this->q(...); return $c($x); } public function p(int $x): int { return $x; } public function q(int $x): int { return 0; }','b'),
('wrong callable reference',0,'public function b(bool $f, int $x): int { return $f ? $this->p($x) : $this->q($x); } public function p(int $x): int { return $x; } public function q(int $x): int { return 0; }','public function b(bool $f, int $x): int { $c = $f ? $this->q(...) : $this->p(...); return $c($x); } public function p(int $x): int { return $x; } public function q(int $x): int { return 0; }','b'),
('unset then read',0,'public function a(array $x): mixed { $x["k"] = 1; unset($x["k"]); return $x["k"] ?? 2; }','public function a(array $x): mixed { $x["k"] = 1; return $x["k"] ?? 2; }','a'),
('new optional ctor-less override',0,'public function a(Kid $k): int { return $k->z(); }','public function a(Kid $k): int { return $k->z(); }','a'),
]
S=sys.argv[1]; ok=0
for n,exp,o,w,m in C:
    for d,b,z in(('old',o,'1'),('new',w,'2')):
        open(f'{S}/work/t/{d}/src/X.php','w').write('<?php declare(strict_types=1); namespace N; class Par { public static function z(): int { return '+(z if 'inherited' in n else '1')+'; } } final class Kid extends Par { '+('public static function z(): int { return 9; }' if 'override' in n and d=='new' else '')+' } final class X { '+b+' }')
        E=[['calls','method:N\\X::b','method:N\\X::a'],['calls','method:N\\X::a','method:N\\'+('Kid' if 'override' in n and d=='new' else 'Par')+'::z']] ; json.dump({'edges':E},open(f'{S}/work/t/{d}.json','w'))
    r=subprocess.run(['php','equiv.php',f'{S}/dl/voku/agent-map/vendor',f'{S}/work/t/old',f'{S}/work/t/new',f'{S}/work/t/old.json',f'{S}/work/t/new.json'],capture_output=True,text=True,cwd=f'{S}/work')
    try: d=json.loads(r.stdout)
    except Exception: print('CRASH',n,r.stdout[-300:],r.stderr[-300:]); continue
    got='method:N\\X::'+m not in d['not_proven']; ok+=got==bool(exp)
    print('ok ' if got==bool(exp) else 'BAD',n,'-> proven' if got else '-> not proven: '+d['not_proven']['method:N\\X::'+m])
print(ok,'/',len(C))
