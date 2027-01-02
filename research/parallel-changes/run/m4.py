"""M4: pairs of changes that are each valid alone. What notices that they do not fit together?"""
import subprocess, os, shutil
W="/tmp/claude-0/s/784279712180/scratchpad/expM/w4"; STAN="/home/user/agent-workspace/packages/agent-loop/vendor/bin/phpstan"
def sh(c,d): return subprocess.run(c,shell=True,cwd=d,capture_output=True,text=True)
T="<?php declare(strict_types=1); foreach (glob(__DIR__ . '/../src/*.php') ?: [] as $f) { require_once $f; } function same(mixed $a, mixed $b): void { if ($a !== $b) { echo 'expected ', var_export($a, true), ' got ', var_export($b, true), PHP_EOL; exit(1); } }\n"
P="<?php declare(strict_types=1);\n"
# name: (base files, change A, change B, a check of both requirements together that neither side brought)
C={
"1 rename / new caller":(
 {"src/Cart.php":P+"final class Cart { public function total(): int { return 3; } }\n","tests/cart.php":T+"same(3, (new Cart())->total());\n"},
 {"src/Cart.php":P+"final class Cart { public function sum(): int { return 3; } }\n","tests/cart.php":T+"same(3, (new Cart())->sum());\n"},
 {"src/Report.php":P+"final class Report { public function line(Cart $c): string { return 'Total ' . $c->total(); } }\n","tests/report.php":T+"same('Total 3', (new Report())->line(new Cart()));\n"},
 "same('Total 3', (new Report())->line(new Cart()));"),
"2 removal / first user":(
 {"src/Text.php":P+"final class Text { public static function short(string $s): string { return substr($s, 0, 3); } public static function up(string $s): string { return strtoupper($s); } }\n","tests/text.php":T+"same('AB', Text::up('ab'));\n"},
 {"src/Text.php":P+"final class Text { public static function up(string $s): string { return strtoupper($s); } }\n"},
 {"src/Title.php":P+"final class Title { public function of(string $s): string { return Text::short($s); } }\n","tests/title.php":T+"same('abc', (new Title())->of('abcdef'));\n"},
 "same('abc', (new Title())->of('abcdef'));"),
"3 may return null / new user":(
 {"src/Users.php":P+"final class Users { public function name(int $id): string { if ($id !== 1) { throw new OutOfBoundsException(); } return 'Ann'; } }\n","tests/users.php":T+"same('Ann', (new Users())->name(1));\n"},
 {"src/Users.php":P+"final class Users { public function name(int $id): ?string { return $id === 1 ? 'Ann' : null; } }\n","tests/users.php":T+"same('Ann', (new Users())->name(1)); same(null, (new Users())->name(2));\n"},
 {"src/Hello.php":P+"final class Hello { public function to(int $id): string { try { return 'Hello ' . trim((new Users())->name($id)); } catch (OutOfBoundsException) { return 'Hello guest'; } } }\n","tests/hello.php":T+"same('Hello Ann', (new Hello())->to(1));\n"},
 "same('Hello guest', (new Hello())->to(2));"),
"4 other default / relies on it":(
 {"src/Price.php":P+"final class Price { public static function net(int $cents, bool $withTax = false): int { return $withTax ? intdiv($cents * 119, 100) : $cents; } }\n","tests/price.php":T+"same(100, Price::net(100, false));\n"},
 {"src/Price.php":P+"final class Price { public static function net(int $cents, bool $withTax = true): int { return $withTax ? intdiv($cents * 119, 100) : $cents; } }\n","tests/price.php":T+"same(119, Price::net(100));\n"},
 {"src/Export.php":P+"final class Export { public function row(int $cents): string { return 'net;' . Price::net($cents); } }\n","tests/export.php":T+"same('net;', substr((new Export())->row(100), 0, 4));\n"},
 "same('net;100', (new Export())->row(100));"),
"5 looser guard / new transition":(
 {"src/Flow.php":P+"final class Flow { public string $state = 'open'; public bool $approved = false;\n public function approve(): void { $this->approved = true; $this->state = 'approved'; }\n\n\n public function close(): void { if ($this->state === 'approved') { $this->state = 'closed'; } }\n}\n","tests/flow.php":T+"$f = new Flow(); $f->close(); same('open', $f->state); $f->approve(); $f->close(); same('closed', $f->state);\n"},
 {"src/Flow.php":P+"final class Flow { public string $state = 'open'; public bool $approved = false;\n public function approve(): void { $this->approved = true; $this->state = 'approved'; }\n\n\n public function close(): void { if (in_array($this->state, ['approved', 'paused'], true)) { $this->state = 'closed'; } }\n}\n","src/Pause.php":P+"final class Pause { public function on(Flow $f): void { if ($f->state === 'approved') { $f->state = 'paused'; } } }\n","tests/pause.php":T+"$f = new Flow(); $f->approve(); (new Pause())->on($f); $f->close(); same('closed', $f->state);\n"},
 {"src/Hold.php":P+"final class Hold { public function on(Flow $f): void { if ($f->state === 'open') { $f->state = 'paused'; } } }\n","tests/hold.php":T+"$f = new Flow(); (new Hold())->on($f); same('paused', $f->state); $f->close(); same('paused', $f->state);\n"},
 "$f = new Flow(); (new Hold())->on($f); $f->close(); same(false, $f->state === 'closed' && !$f->approved);"),
"6 less cache cleared / new cached value":(
 {"src/Store.php":P+"final class Store { /** @var array<string, mixed> */ public array $cache = []; /** @var array<int, string> */ public array $rows = [];\n public function save(int $id, string $n): void { $this->rows[$id] = $n; $this->cache = []; }\n public function one(int $id): mixed { return $this->cache[\"one:$id\"] ??= $this->rows[$id]; } }\n","tests/store.php":T+"$s = new Store(); $s->save(1, 'a'); same('a', $s->one(1)); $s->save(1, 'b'); same('b', $s->one(1));\n"},
 {"src/Store.php":P+"final class Store { /** @var array<string, mixed> */ public array $cache = []; /** @var array<int, string> */ public array $rows = [];\n public function save(int $id, string $n): void { $this->rows[$id] = $n; unset($this->cache[\"one:$id\"]); }\n public function one(int $id): mixed { return $this->cache[\"one:$id\"] ??= $this->rows[$id]; } }\n"},
 {"src/Listing.php":P+"final class Listing { public function count(Store $s): mixed { return $s->cache['count'] ??= count($s->rows); } }\n","tests/listing.php":T+"$s = new Store(); $s->save(1, 'a'); same(1, (new Listing())->count($s)); same(1, (new Listing())->count($s));\n"},
 "$s = new Store(); $s->save(1, 'a'); (new Listing())->count($s); $s->save(2, 'b'); same(2, (new Listing())->count($s));"),
"7 constant in another unit / new user":(
 {"src/Limits.php":P+"final class Limits { public const int WAIT = 5; }\n","src/Poll.php":P+"final class Poll { public function millis(): int { return Limits::WAIT * 1000; } }\n","tests/poll.php":T+"same(5000, (new Poll())->millis());\n"},
 {"src/Limits.php":P+"final class Limits { public const int WAIT = 5000; }\n","src/Poll.php":P+"final class Poll { public function millis(): int { return Limits::WAIT; } }\n"},
 {"src/Retry.php":P+"final class Retry { public function seconds(int $n): int { return $n * Limits::WAIT; } }\n","tests/retry.php":T+"same(2 * Limits::WAIT, (new Retry())->seconds(2));\n"},
 "same(10, (new Retry())->seconds(2));"),
}
def put(d,f):
    for p,c in f.items(): os.makedirs(os.path.dirname(f"{d}/{p}"),exist_ok=True); open(f"{d}/{p}","w").write(c)
def tests(d): return all(sh(f"php {t}",d).returncode==0 for t in sorted(os.path.join("tests",x) for x in os.listdir(d+"/tests")))
def stan(d):
    r=sh(f"php -d memory_limit=1G {STAN} analyse -q --no-progress --level=8 src",d); return r.returncode==0
print(f"{'pair':42} alone ok  Git     PHPStan  tests of both  together")
for n,(b,A,B,o) in C.items():
    d=f"{W}/{n[0]}"; shutil.rmtree(d,ignore_errors=True); os.makedirs(d); g="git -c user.name=x -c user.email=x@x.invalid "
    sh("git init -q -b base",d); put(d,b); sh(f"git add -A; {g} commit -qm base",d); ok=[tests(d),stan(d)]
    for s,f in (("A",A),("B",B)): sh(f"git checkout -q -b {s} base",d); put(d,f); sh(f"git add -A; {g} commit -qm {s}",d); ok+=[tests(d),stan(d)]
    m=sh(f"{g} merge -q --no-edit A",d); clean=m.returncode==0; st,te=stan(d),tests(d)
    put(d,{"oracle.php":T.replace("/../src","/src")+o+"\n"}); orc=sh("php oracle.php",d).returncode==0
    print(f"{n:42} {'yes' if all(ok) else 'NO '+str(ok):8}  {'clean' if clean else 'conflict':7} {'silent' if st else 'reports':8} {'pass' if te else 'FAIL':14} {'fits' if orc else 'broken'}")
