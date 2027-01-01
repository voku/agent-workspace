<?php
/** Approach C. usage: equiv.php VENDOR OLDDIR NEWDIR OLDGRAPH NEWGRAPH -> JSON
 *  A method is "proven" only if old and new give the same return value, exception, state
 *  writes and ordered side effects on every joint path, for all inputs. Else "not proven". */
declare(strict_types=1);
use PhpParser\Node; use PhpParser\Node\Expr; use PhpParser\Node\Stmt; use PhpParser\Node\Scalar;
ini_set('memory_limit', '3G'); ini_set('zend.assertions', '-1');
[, $vendor, $oldDir, $newDir, $oldGraph, $newGraph] = $argv; define('CHANGED_NS', array_filter(explode(',', $argv[6] ?? ''))); // upgraded packages: behaviour unknown
function upgraded(string $c): bool { foreach (CHANGED_NS as $n) if (str_starts_with($c, $n)) return true; return false; }
require $vendor . '/autoload.php';

final class Bail extends Exception {}
final class Ret extends Exception { public function __construct(public int $t) { parent::__construct(); } }
final class Thr extends Exception { public function __construct(public int $t) { parent::__construct(); } }
final class Brk extends Exception { public function __construct(public string $k) { parent::__construct(); } }

/** hash-consed terms, shared by both versions: equal meaning-by-construction <=> equal id */
final class T {
    public static array $tab = []; public static array $ix = [];
    public static function mk(string $op, int|string ...$a): int {
        $k = $op . "\x01" . implode("\x01", array_map(static fn ($x) => is_int($x) ? "#$x" : "s$x", $a));
        if (!isset(self::$ix[$k])) { self::$tab[] = [$op, ...$a]; self::$ix[$k] = count(self::$tab) - 1; }
        return self::$ix[$k];
    }
    public static function lit(mixed $v): int { return self::mk('lit', gettype($v) . ':' . (is_float($v) ? serialize($v) : var_export($v, true))); }
    public static function isLit(int $t): bool { return self::$tab[$t][0] === 'lit'; }
    public static function mentions(int $t, array &$names, array &$seen): void {
        if (isset($seen[$t])) return; $seen[$t] = true; $n = self::$tab[$t];
        if ($n[0] === 'var') { $names[$n[1]] = true; return; }
        foreach (array_slice($n, 1) as $x) if (is_int($x)) self::mentions($x, $names, $seen);
    }
}

final class Rev {
    /** @var array<string,Stmt\ClassLike> */ public array $cls = []; /** @var array<string,Stmt\ClassMethod> */ public array $m = [];
    public array $owner = []; public array $calls = []; public array $text = []; public array $sup = []; public array $rel = [];
    public function __construct(string $dir, string $graph) {
        $p = (new PhpParser\ParserFactory())->createForNewestSupportedVersion();
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$dir/src", FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() !== 'php') continue;
            $src = file_get_contents($f->getPathname()); $ast = $p->parse($src);
            $tr = new PhpParser\NodeTraverser(new PhpParser\NodeVisitor\NameResolver()); $ast = $tr->traverse($ast);
            foreach ((new PhpParser\NodeFinder())->findInstanceOf($ast, Stmt\ClassLike::class) as $c) {
                if (!isset($c->namespacedName)) continue; $n = $c->namespacedName->toString(); $this->cls[$n] = $c;
                $this->rel[$n] = substr($f->getPathname(), strlen($dir) + 1);
                foreach ($c->getMethods() as $m) {
                    $id = "method:$n::" . $m->name->toString(); $this->m[$id] = $m; $this->owner[$id] = $n;
                    $this->text[$id] = preg_replace('/\s+/', ' ', substr($src, $m->getStartFilePos(), $m->getEndFilePos() - $m->getStartFilePos() + 1));
                }
            }
        }
        foreach ($this->cls as $n => $c) {
            $s = []; if ($c instanceof Stmt\Class_ && $c->extends) $s[] = $c->extends->toString();
            foreach ($c instanceof Stmt\Interface_ ? $c->extends : ($c->implements ?? []) as $i) $s[] = $i->toString();
            foreach ($c->getTraitUses() as $u) foreach ($u->traits as $t) $s[] = $t->toString();
            $this->sup[$n] = $s;
        }
        foreach (json_decode(file_get_contents($graph), true)['edges'] as [$k, $a, $b]) {
            if ($k === 'calls') $this->calls[$a][$b] = true;
            if ($k === 'instantiates') $this->calls[$a][preg_replace('/^\w+:/', 'method:', $b) . '::__construct'] = true;
        }
    }
    public function ancestors(string $c): array { $o = []; $q = $this->sup[$c] ?? []; while ($q) { $x = array_pop($q); if (isset($o[$x])) continue; $o[$x] = true; array_push($q, ...($this->sup[$x] ?? [])); } return array_keys($o); }
    public function declaring(string $c, string $m): string { foreach ([$c, ...$this->ancestors($c)] as $x) if (isset($this->m["method:$x::$m"]) && $this->m["method:$x::$m"]->stmts !== null) return "method:$x::$m"; return "method:$c::$m"; }
    public function final(string $c): bool { $n = $this->cls[$c] ?? null; return $n instanceof Stmt\Enum_ || ($n instanceof Stmt\Class_ && $n->isFinal()); }
    public function const(string $c, string $k): ?Node {
        foreach ([$c, ...$this->ancestors($c)] as $x) { if (!isset($this->cls[$x])) continue; foreach ($this->cls[$x]->getConstants() as $cc) foreach ($cc->consts as $q) if ($q->name->toString() === $k) return $q->value; } return null;
    }
}

const PURE = ['count','strlen','in_array','array_key_exists','array_keys','array_values','array_merge','array_slice','array_unique','array_flip','array_reverse','array_column','array_fill_keys','array_diff','array_diff_key','array_intersect','array_intersect_key','array_is_list','array_key_first','array_key_last','array_sum','array_search','implode','explode','sprintf','str_contains','str_starts_with','str_ends_with','str_replace','str_pad','strpos','stripos','strrpos','substr','substr_count','strtolower','strtoupper','ucfirst','lcfirst','ucwords','trim','ltrim','rtrim','strcmp','strcasecmp','strncmp','strncasecmp','strnatcmp','strrev','nl2br','addslashes','preg_quote','abs','floor','ceil','round','is_string','is_int','is_array','is_bool','is_float','is_numeric','is_object','is_callable','is_iterable','is_scalar','ctype_digit','ctype_alpha','ctype_alnum','ctype_upper','ctype_lower','ctype_space','ctype_xdigit','dirname','basename','md5','sha1','hash','bin2hex','base64_encode','rawurlencode','urlencode','intval','strval','floatval','boolval','ord','chr','dechex','hexdec','var_export','mb_strlen','mb_substr','mb_strtolower','mb_strtoupper','htmlspecialchars','number_format','gettype','get_debug_type','array_product','array_count_values','array_replace','substr_replace','strtr','wordwrap','version_compare','levenshtein','similar_text'];
const NEVER = ['compact','extract','func_get_args','func_num_args','func_get_arg','debug_backtrace','get_defined_vars','eval'];

final class V { // one version: evaluation + canonical text
    public ?Prover $p = null; public array $env = []; public int $H = 0; public array $ctx = []; public int $depth = 0; public array $warn = [];
    public function __construct(public Rev $r, public string $tag) {}
    private function me(): string { return end($this->ctx); }
    private function cur(): string { return $this->r->owner[$this->me()]; }
    private function name(Node\Name $n): string { $s = $n->toString(); return match (strtolower($s)) { 'self' => $this->cur(), 'static' => $this->r->final($this->cur()) ? $this->cur() : 'static', default => $s }; }

    /** symbol of a called method; gets the version tag when a possible target is not proven */
    public function sym(string $m, ?string $class): string {
        $me = $this->me(); $low = strtolower($m);
        if ($class !== null && $class !== 'static') return "$class::$low" . ($this->p->bad($this->r->declaring($class, $m), $this->r) || ($low === '__construct' && $this->p->badClass($class)) ? $this->tag : '');
        $hit = false; foreach ($this->r->calls[$me] ?? [] as $t => $_) if (strcasecmp(substr($t, strrpos($t, '::') + 2), $m) === 0) { $hit = true; if ($this->p->bad($t, $this->r)) return "->$low{$this->tag}"; }
        if (!$hit && isset($this->p->badNames[$low])) return "->$low{$this->tag}";
        return "->$low";
    }
    private function target(string $m, ?string $class, bool $onThis): ?string {
        if ($class === null && $onThis) { $class = $this->cur(); $id = "method:$class::$m"; $n = $this->r->m[$id] ?? null; if (!$n || !($n->isPrivate() || $this->r->final($class))) return null; }
        elseif ($class === null) { $c = []; foreach ($this->r->calls[$this->me()] ?? [] as $t => $_) if (str_ends_with($t, "::$m")) $c[] = $t; if (count($c) !== 1) return null; $id = $c[0]; $n = $this->r->m[$id] ?? null; if (!$n || !($n->isPrivate() || $n->isFinal() || $this->r->final($this->r->owner[$id]))) return null; }
        else $id = "method:$class::$m";
        $n = $this->r->m[$id] ?? null; if (!$n || $n->stmts === null || !$this->p->inlinable($id)) return null;
        return in_array($id, $this->ctx, true) || $this->depth > 3 ? null : $id;
    }

    // ---- canonical text (alpha-renamed, comments and layout gone, constants resolved)
    public function canon(mixed $n, array &$v): string {
        if ($n === null) return '~'; if (is_array($n)) return '[' . implode(',', array_map(function ($x) use (&$v) { return $this->canon($x, $v); }, $n)) . ']';
        if (!$n instanceof Node) return var_export($n, true);
        if ($n instanceof Expr\Variable && is_string($n->name)) { if ($n->name === 'this') return '$this'; $v[$n->name] ??= count($v); return '$' . $v[$n->name]; }
        if ($n instanceof Scalar\MagicConst\Line) throw new Bail('line');
        if ($n instanceof Stmt\Nop) return '';
        if ($n instanceof Node\Name) return $this->name($n);
        if ($n instanceof Scalar\Int_ || $n instanceof Scalar\Float_ || $n instanceof Scalar\String_) return var_export($n->value, true);
        if ($n instanceof Expr\ClassConstFetch && $n->class instanceof Node\Name && $n->name instanceof Node\Identifier) { $c = $this->name($n->class); $k = $n->name->toString(); $e = $c === 'static' ? null : $this->r->const($c, $k); if ($e) { $x = []; $this->ctx[] = $this->fake($c); try { return '(' . $this->canon($e, $x) . ')'; } finally { array_pop($this->ctx); } } return "$c::$k" . ($this->p->badClass($c) ? $this->tag : ''); }
        $extra = '';
        if (($n instanceof Expr\MethodCall || $n instanceof Expr\NullsafeMethodCall) && $n->name instanceof Node\Identifier) $extra = $this->sym($n->name->toString(), null);
        if ($n instanceof Expr\StaticCall && $n->name instanceof Node\Identifier && $n->class instanceof Node\Name) { $c = $this->name($n->class); $extra = $this->sym($n->name->toString(), $c === 'parent' ? null : $c); }
        if ($n instanceof Expr\New_ && $n->class instanceof Node\Name) $extra = $this->sym('__construct', $this->name($n->class));
        $o = $n->getType() . $extra . '('; foreach ($n->getSubNodeNames() as $s) { if ($s === 'attrGroups') continue; $o .= $this->canon($n->$s, $v) . ';'; }
        return $o . ')';
    }
    private function fake(string $class): string { $id = "class:$class"; $this->r->owner[$id] = $class; return $id; }

    // ---- symbolic execution
    public function lv(string $n): int { return $this->env[$n] ?? T::mk('undef', $n); }
    public function run(?array $stmts): void { foreach ($stmts ?? [] as $s) $this->st($s); }
    public function st(Stmt $s): void {
        $this->p->tick();
        if ($s instanceof Stmt\Expression) { $this->ev($s->expr); return; }
        if ($s instanceof Stmt\Return_) throw new Ret($s->expr ? $this->ev($s->expr) : T::lit(null));
        if ($s instanceof Stmt\If_) { if ($this->cond($s->cond)) { $this->run($s->stmts); return; } foreach ($s->elseifs as $e) if ($this->cond($e->cond)) { $this->run($e->stmts); return; } if ($s->else) $this->run($s->else->stmts); return; }
        if ($s instanceof Stmt\Echo_) { foreach ($s->exprs as $e) $this->fx('echo', $this->ev($e)); return; }
        if ($s instanceof Stmt\Nop) return; if ($s instanceof Stmt\Block) { $this->run($s->stmts); return; }
        if ($s instanceof Stmt\Continue_ && $s->num === null) throw new Brk('continue'); if ($s instanceof Stmt\Break_ && $s->num === null) throw new Brk('break');
        if ($s instanceof Stmt\Unset_) { foreach ($s->vars as $x) if ($x instanceof Expr\Variable && is_string($x->name)) unset($this->env[$x->name]); elseif ($x instanceof Expr\ArrayDimFetch && $x->dim) { $b = $this->read($x->var); $this->assign($x->var, T::mk('without', $b, $this->ev($x->dim))); } else throw new Bail('unset'); return; }
        $this->opaque($s);
    }
    /** a loop, try or switch: one uninterpreted step over its inputs and the state */
    private function opaque(Stmt $s): void {
        if (!($s instanceof Stmt\Foreach_ || $s instanceof Stmt\For_ || $s instanceof Stmt\While_ || $s instanceof Stmt\Do_ || $s instanceof Stmt\Switch_ || $s instanceof Stmt\TryCatch)) throw new Bail($s->getType());
        $f = new PhpParser\NodeFinder(); $k = $this->p->loop[spl_object_id($s)] ?? null;
        if ($f->findFirst([$s], static fn ($n) => ($n instanceof Stmt\Break_ || $n instanceof Stmt\Continue_) && $n->num !== null)) throw new Bail('break n');
        if ($k !== null) {
            if ($s instanceof Stmt\Foreach_) $in = [$this->ev($s->expr)]; else { $in = []; if ($s instanceof Stmt\For_) foreach ($s->init as $e) $this->ev($e); }
            foreach ($k['in'] as $n) $in[] = $this->lv($n); $L = T::mk('loop', $k['id'], $this->H, ...$in);
            foreach ($k['out'] as $n) $this->env[$n] = T::mk('out', $L, $n);
        } else {
            $v = []; $c = $this->canon($s, $v); $in = []; foreach ($v as $n => $_) $in[] = $this->lv((string) $n);
            $L = T::mk('opaque', md5($c), $this->H, ...$in);
            foreach (self::assigned($s) as $n => $_) if (isset($v[$n])) $this->env[$n] = T::mk('out', $L, (string) $v[$n]);
        }
        $this->H = T::mk('post', $L); if ($f->findInstanceOf([$s], Stmt\Return_::class) && $this->p->decide(T::mk('returned', $L))) throw new Ret(T::mk('retval', $L));
        if ($s instanceof Stmt\TryCatch) foreach (self::leaves($s) as $b) if ($this->p->decide(T::mk('left', $L, $b))) throw new Brk($b);
    }
    private static function leaves(mixed $n): array { if (is_array($n)) return array_unique(array_merge([], ...array_map(self::leaves(...), $n))); if (!$n instanceof Node || $n instanceof Expr || $n instanceof Stmt\Foreach_ || $n instanceof Stmt\For_ || $n instanceof Stmt\While_ || $n instanceof Stmt\Do_ || $n instanceof Stmt\Switch_) return []; if ($n instanceof Stmt\Break_) return ['break']; if ($n instanceof Stmt\Continue_) return ['continue']; return array_unique(array_merge([], ...array_map(static fn ($k) => self::leaves($n->$k), $n->getSubNodeNames()))); }
    public static function assigned(Node $s): array {
        $o = []; $f = new PhpParser\NodeFinder(); $root = static function ($x) { while ($x instanceof Expr\ArrayDimFetch) $x = $x->var; return $x; };
        $add = static function ($x) use (&$o, &$add, $root) { $x = $root($x); if ($x instanceof Expr\Variable && is_string($x->name)) $o[$x->name] = true; elseif ($x instanceof Expr\List_ || $x instanceof Expr\Array_) foreach ($x->items as $i) if ($i) $add($i->value); };
        foreach ($f->find([$s], static fn ($n) => true) as $n) {
            if ($n instanceof Expr\Assign || $n instanceof Expr\AssignOp || $n instanceof Expr\AssignRef || $n instanceof Expr\PreInc || $n instanceof Expr\PostInc || $n instanceof Expr\PreDec || $n instanceof Expr\PostDec) $add($n->var);
            if ($n instanceof Stmt\Foreach_) { $add($n->valueVar); if ($n->keyVar) $add($n->keyVar); } if ($n instanceof Stmt\Catch_ && $n->var) $add($n->var);
            if ($n instanceof Stmt\Unset_) foreach ($n->vars as $x) $add($x);
            if (($n instanceof Expr\FuncCall || $n instanceof Expr\MethodCall || $n instanceof Expr\StaticCall)) foreach ($n->args as $a) if ($a instanceof Node\Arg) $add($a->value); // may be by reference
        }
        return $o;
    }
    private function fx(string $op, int|string ...$a): int { $t = T::mk($op, ...[...$a, $this->H]); $this->H = T::mk('post', $t); return $t; }
    public function cond(Expr $e): bool {
        if ($e instanceof Expr\BooleanNot) return !$this->cond($e->expr);
        if ($e instanceof Expr\BinaryOp\BooleanAnd || $e instanceof Expr\BinaryOp\LogicalAnd) return $this->cond($e->left) && $this->cond($e->right);
        if ($e instanceof Expr\BinaryOp\BooleanOr || $e instanceof Expr\BinaryOp\LogicalOr) return $this->cond($e->left) || $this->cond($e->right);
        if ($e instanceof Expr\Isset_) { foreach ($e->vars as $x) if ($this->p->isNull($this->quiet($x))) return false; return true; }
        if ($e instanceof Expr\Empty_) return !$this->p->decide($this->quiet($e->expr));
        return $this->p->decide($this->ev($e));
    }
    /** read under isset/??: no warning, null when any step is missing */
    private function quiet(Expr $e): int {
        if ($e instanceof Expr\ArrayDimFetch && $e->dim) { $b = $this->quiet($e->var); return $this->dim($b, $this->ev($e->dim)); }
        if ($e instanceof Expr\PropertyFetch || $e instanceof Expr\NullsafePropertyFetch) { $b = $this->quiet($e->var); if ($this->p->isNull($b)) return T::lit(null); return $this->get($b, $e->name); }
        if ($e instanceof Expr\Variable && is_string($e->name) && $e->name !== 'this') return $this->env[$e->name] ?? T::lit(null);
        return $this->ev($e);
    }
    private function dim(int $b, int $k): int {
        for ($x = $b; T::$tab[$x][0] === 'store'; $x = T::$tab[$x][1]) { if (T::$tab[$x][2] === $k) return T::$tab[$x][3]; if (!T::isLit($k) || !T::isLit(T::$tab[$x][2])) break; }
        return T::mk('dim', $b, $k);
    }
    private function get(int $o, Node $name): int {
        if (!$name instanceof Node\Identifier) throw new Bail('dynamic property'); $p = $name->toString(); $h = $this->H;
        while (T::$tab[$h][0] === 'put') { [, $h2, $o2, $p2, $v2] = T::$tab[$h]; if ($p2 === $p) { if ($o2 === $o) return $v2; break; } $h = $h2; }
        return $this->p->immutable($p) ? T::mk('get', $o, $p) : T::mk('get', $o, $p, $h);
    }
    private function assign(Expr $to, int $v): void {
        if ($to instanceof Expr\Variable && is_string($to->name) && $to->name !== 'this') { $this->env[$to->name] = $v; return; }
        if ($to instanceof Expr\ArrayDimFetch) { $b = $this->read($to->var); $this->assign($to->var, $to->dim ? T::mk('store', $b, $this->ev($to->dim), $v) : T::mk('push', $b, $v)); return; }
        if ($to instanceof Expr\PropertyFetch && $to->name instanceof Node\Identifier) { $this->H = T::mk('put', $this->H, $this->ev($to->var), $to->name->toString(), $v); return; }
        if ($to instanceof Expr\StaticPropertyFetch && $to->class instanceof Node\Name && $to->name instanceof Node\VarLikeIdentifier) { $this->H = T::mk('put', $this->H, T::mk('cls', $this->name($to->class)), $to->name->toString(), $v); return; }
        if ($to instanceof Expr\List_ || $to instanceof Expr\Array_) { foreach ($to->items as $i => $it) if ($it) { if ($it->byRef) throw new Bail('ref'); $k = $it->key ? $this->ev($it->key) : T::lit($i); $d = $this->dim($v, $k); $this->warn[$d] = true; $this->assign($it->value, $d); } return; }
        throw new Bail('assign ' . $to->getType());
    }
    private function read(Expr $e): int { return $e instanceof Expr\ArrayDimFetch && $e->dim ? $this->dim($this->read($e->var), $this->ev($e->dim)) : ($e instanceof Expr\Variable && is_string($e->name) && $e->name !== 'this' ? ($this->env[$e->name] ?? T::mk('arr')) : $this->ev($e)); }
    private function args(array $as, ?Stmt\ClassMethod $sig = null): array {
        $o = []; foreach ($as as $i => $a) { if (!$a instanceof Node\Arg) throw new Bail('fcc'); $t = $this->ev($a->value); if ($a->unpack) $t = T::mk('spread', $t);
            if ($a->name) { $k = null; foreach ($sig?->params ?? [] as $j => $q) if ($q->var->name === $a->name->toString()) $k = $j; if ($k === null) $t = T::mk('named', $a->name->toString(), $t); else { $o[$k] = $t; continue; } } $o[$i] = $t; }
        ksort($o); return $o;
    }
    private function refs(array $as, int $call, ?callable $isRef): void {
        foreach ($as as $i => $a) if ($a instanceof Node\Arg && $isRef && $isRef($i)) $this->assign($a->value, T::mk('refout', $call, (string) $i));
    }
    private function inline(string $id, int $this_, array $as): ?int {
        $m = $this->r->m[$id]; $f = new PhpParser\NodeFinder();
        if ($m->byRef || $f->findFirst($m->stmts, static fn ($n) => $n instanceof Expr\Yield_ || $n instanceof Expr\YieldFrom || $n instanceof Stmt\Static_)) return null;
        foreach ($as as $t) if (in_array(T::$tab[$t][0], ['spread', 'named'], true)) return null;
        $save = $this->env; $env = ['this' => $this_];
        foreach ($m->params as $i => $q) { if ($q->byRef || $q->variadic) return null; if (isset($as[$i])) $env[$q->var->name] = $as[$i]; elseif ($q->default) { $this->ctx[] = $id; $env[$q->var->name] = $this->ev($q->default); array_pop($this->ctx); } else return null;
            if ($q->type && str_contains(strtolower($this->canonType($q->type)), 'float')) $env[$q->var->name] = T::mk('tofloat', $env[$q->var->name]); }
        $this->env = $env; $this->ctx[] = $id; $this->depth++;
        try { $this->run($m->stmts); return T::lit(null); } catch (Ret $x) { return $x->t; } finally { $this->env = $save; array_pop($this->ctx); $this->depth--; }
    }
    private function canonType(?Node $t): string { $v = []; return $this->canon($t, $v); }

    public function ev(Expr $e): int {
        $this->p->tick(); $B = 'PhpParser\Node\Expr\BinaryOp\\';
        switch (true) {
            case $e instanceof Expr\Variable: if (!is_string($e->name)) throw new Bail('varvar'); return $this->lv($e->name);
            case $e instanceof Scalar\Int_: case $e instanceof Scalar\Float_: case $e instanceof Scalar\String_: return T::lit($e->value);
            case $e instanceof Scalar\InterpolatedString: $o = []; foreach ($e->parts as $q) $o[] = $q instanceof Node\InterpolatedStringPart ? T::lit($q->value) : $this->ev($q); return $this->concat($o);
            case $e instanceof Scalar\MagicConst\Class_: return T::lit($this->cur()); case $e instanceof Scalar\MagicConst\Dir: return T::mk('dir', dirname($this->r->rel[$this->cur()]));
            case $e instanceof Scalar\MagicConst: throw new Bail('magic');
            case $e instanceof Expr\ConstFetch: $n = strtolower($e->name->toString()); return match ($n) { 'true' => T::lit(true), 'false' => T::lit(false), 'null' => T::lit(null), default => T::mk('const', $e->name->toString()) };
            case $e instanceof Expr\ClassConstFetch:
                if (!$e->class instanceof Node\Name || !$e->name instanceof Node\Identifier) return T::mk('cconst', $e->class instanceof Node\Name ? T::mk('cls', $this->name($e->class)) : $this->ev($e->class), $e->name->toString());
                $c = $this->name($e->class); $k = $e->name->toString(); if ($k === 'class') return $c === 'static' ? T::mk('static') : T::lit($c); $x = $c === 'static' ? null : $this->r->const($c, $k);
                if ($x) { $this->ctx[] = $this->fake($c); try { return $this->ev($x); } finally { array_pop($this->ctx); } } return T::mk('cconst', $c . ($this->p->badClass($c) ? $this->tag : ''), $k);
            case $e instanceof Expr\Assign: $v = null; if ($e->var instanceof Expr\PropertyFetch && !($e->var->var instanceof Expr\Variable)) { throw new Bail('nested property write'); } $v = $this->ev($e->expr); $this->assign($e->var, $v); return $v;
            case $e instanceof Expr\AssignOp\Coalesce: $o = $this->quiet($e->var); if (!$this->p->isNull($o)) return $o; $v = $this->ev($e->expr); $this->assign($e->var, $v); return $v;
            case $e instanceof Expr\AssignOp: $c = $B . substr(strrchr($e::class, '\\'), 1); $a = $this->read($e->var); $b = $this->ev($e->expr); $v = $this->bin(rtrim(substr(strrchr($c, '\\'), 1), '_'), $a, $b); $this->assign($e->var, $v); return $v;
            case $e instanceof Expr\PreInc: case $e instanceof Expr\PreDec: $v = $this->bin($e instanceof Expr\PreInc ? 'Plus' : 'Minus', $this->read($e->var), T::lit(1)); $this->assign($e->var, $v); return $v;
            case $e instanceof Expr\PostInc: case $e instanceof Expr\PostDec: $o = $this->read($e->var); $this->assign($e->var, $this->bin($e instanceof Expr\PostInc ? 'Plus' : 'Minus', $o, T::lit(1))); return $o;
            case $e instanceof Expr\BinaryOp\Coalesce: $v = $this->quiet($e->left); return $this->p->isNull($v) ? $this->ev($e->right) : $v;
            case $e instanceof Expr\BinaryOp\BooleanAnd: case $e instanceof Expr\BinaryOp\BooleanOr: case $e instanceof Expr\BinaryOp\LogicalAnd: case $e instanceof Expr\BinaryOp\LogicalOr: case $e instanceof Expr\BooleanNot: case $e instanceof Expr\Isset_: case $e instanceof Expr\Empty_: return T::lit($this->cond($e));
            case $e instanceof Expr\BinaryOp: $a = $this->ev($e->left); $b = $this->ev($e->right); return $this->bin(rtrim(substr(strrchr($e::class, '\\'), 1), '_'), $a, $b);
            case $e instanceof Expr\Ternary: if ($e->if === null) { $v = $this->ev($e->cond); return $this->p->decide($v) ? $v : $this->ev($e->else); } return $this->cond($e->cond) ? $this->ev($e->if) : $this->ev($e->else);
            case $e instanceof Expr\Match_: $s = $this->ev($e->cond); $d = null; foreach ($e->arms as $a) { if ($a->conds === null) { $d = $a; continue; } foreach ($a->conds as $c) { if (T::$tab[$s][0] === 'lit' && T::$tab[$s][1] === T::$tab[T::lit(true)][1]) { $x = $this->ev($c); $hit = $this->p->decide($this->bin('Identical', $x, $s)); } else $hit = $this->p->decide($this->bin('Identical', $s, $this->ev($c))); if ($hit) return $this->ev($a->body); } } if ($d) return $this->ev($d->body); throw new Thr(T::mk('UnhandledMatch', $s));
            case $e instanceof Expr\Throw_: throw new Thr($this->ev($e->expr));
            case $e instanceof Expr\Array_: $o = T::mk('arr'); foreach ($e->items as $i) { if ($i->byRef) throw new Bail('ref'); $k = $i->key ? $this->ev($i->key) : null; $v = $this->ev($i->value); $o = $i->unpack ? T::mk('spreadin', $o, $v) : ($k !== null ? T::mk('store', $o, $k, $v) : T::mk('push', $o, $v)); } return $o;
            case $e instanceof Expr\ArrayDimFetch: if (!$e->dim) throw new Bail('dim'); $d = $this->dim($this->ev($e->var), $this->ev($e->dim)); if (T::$tab[$d][0] === 'dim') $this->warn[$d] = true; return $d;
            case $e instanceof Expr\PropertyFetch: return $this->get($this->ev($e->var), $e->name);
            case $e instanceof Expr\NullsafePropertyFetch: $o = $this->ev($e->var); return $this->p->isNull($o) ? T::lit(null) : $this->get($o, $e->name);
            case $e instanceof Expr\StaticPropertyFetch: if (!$e->class instanceof Node\Name || !$e->name instanceof Node\VarLikeIdentifier) throw new Bail('sprop'); return T::mk('get', T::mk('cls', $this->name($e->class)), $e->name->toString(), $this->H);
            case $e instanceof Expr\Instanceof_: return T::mk('instanceof', $this->ev($e->expr), $e->class instanceof Node\Name ? $this->name($e->class) : $this->ev($e->class));
            case $e instanceof Expr\Cast: $k = substr(strrchr($e::class, '\\'), 1); $v = $this->ev($e->expr); return $k === 'Bool_' ? T::lit($this->p->decide($v)) : T::mk('cast', $k, $v);
            case $e instanceof Expr\UnaryMinus: $v = $this->ev($e->expr); return T::mk('neg', $v);
            case $e instanceof Expr\Closure: foreach ($e->uses as $u) if ($u->byRef) throw new Bail('closure by ref'); // fallthrough
            case $e instanceof Expr\ArrowFunction: $v = []; $c = $this->canon($e, $v); $in = []; foreach ($v as $n => $_) $in[] = $this->env[$n] ?? T::mk('undef', (string) $v[$n]); return T::mk('closure', md5($c), $this->lv('this'), ...$in);
            case $e instanceof Expr\New_: if (!$e->class instanceof Node\Name) throw new Bail('new dyn'); $c = $this->name($e->class); $sig = $this->r->m["method:$c::__construct"] ?? null; return $this->fx('new', $this->sym('__construct', $c), ...$this->args($e->args, $sig));
            case $e instanceof Expr\FuncCall: return $this->fn($e);
            case ($e instanceof Expr\MethodCall || $e instanceof Expr\StaticCall) && $e->isFirstClassCallable(): // a bound reference; invoking it is the call
                if (!$e->name instanceof Node\Identifier) throw new Bail('dyn fcc'); $m = $e->name->toString(); if ($e instanceof Expr\MethodCall) return T::mk('fcc', $this->sym($m, null), $this->ev($e->var));
                if (!$e->class instanceof Node\Name) throw new Bail('dyn static'); $c = $this->name($e->class); return T::mk('fcc', $this->sym($m, $c === 'parent' ? null : $c), $c === 'parent' || $c === 'static' ? $this->lv('this') : T::mk('cls', $c));
            case $e instanceof Expr\NullsafeMethodCall: case $e instanceof Expr\MethodCall: case $e instanceof Expr\StaticCall:
                if (!$e->name instanceof Node\Identifier) throw new Bail('dyn call'); $m = $e->name->toString(); if (strcasecmp($m, 'bindParam') === 0) throw new Bail('bindParam');
                if ($e instanceof Expr\StaticCall) { if (!$e->class instanceof Node\Name) throw new Bail('dyn static'); $c = $this->name($e->class); $o = $c === 'parent' || $c === 'static' ? $this->lv('this') : T::mk('cls', $c); $cc = $c === 'parent' ? null : $c; $onThis = false; }
                else { $o = $this->ev($e->var); $cc = null; $onThis = $e->var instanceof Expr\Variable && $e->var->name === 'this'; if ($e instanceof Expr\NullsafeMethodCall && $this->p->isNull($o)) return T::lit(null); }
                $id = $this->target($m, $cc === 'static' ? null : $cc, $onThis); $sig = $id ? $this->r->m[$id] : $this->p->anySig($m, $this->r, $this->me()); $as = $this->args($e->args, $sig);
                if ($id) { $self = $e instanceof Expr\StaticCall && !$this->r->m[$id]->isStatic() ? $this->lv('this') : $o; $r = $this->inline($id, $self, $as); if ($r !== null) return $r; }
                $t = $this->fx('call', $this->sym($m, $cc), $o, ...$as); $this->refs($e->args, $t, $this->p->refSig($m)); return $t;
            case $e instanceof Expr\ErrorSuppress: return $this->fx('silent', $this->ev($e->expr));
            case $e instanceof Expr\Clone_: return $this->fx('clone', $this->ev($e->expr));
            case $e instanceof Expr\Exit_: throw new Thr(T::mk('exit', $e->expr ? $this->ev($e->expr) : T::lit(null)));
        }
        throw new Bail($e->getType());
    }
    private function fn(Expr\FuncCall $e): int {
        if ($e->isFirstClassCallable()) return $e->name instanceof Node\Name ? T::mk('fccfn', strtolower($e->name->toString())) : $this->ev($e->name);
        if (!$e->name instanceof Node\Name) { $f = $this->ev($e->name); if (T::$tab[$f][0] === 'fcc') return $this->fx('call', T::$tab[$f][1], T::$tab[$f][2], ...$this->args($e->args)); return $this->fx('invoke', $f, ...$this->args($e->args)); }
        $n = strtolower($e->name->toString()); if (in_array($n, NEVER, true)) throw new Bail($n); $as = $this->args($e->args);
        if ($n === 'is_null' && count($as) === 1) return $this->bin('Identical', $as[0], T::lit(null));
        if (in_array($n, PURE, true)) return T::mk('pure', $n, ...$as);
        $t = $this->fx('fn', $n, ...$as);
        if (function_exists($n)) { $r = (new ReflectionFunction($n))->getParameters(); $this->refs($e->args, $t, static function (int $i) use ($r) { $q = $r[$i] ?? (end($r) ?: null); return $q && $q->isPassedByReference() && ($i < count($r) || $q->isVariadic()); }); }
        else foreach ($e->args as $i => $a) if ($a instanceof Node\Arg && $a->value instanceof Expr\Variable) $this->assign($a->value, T::mk('refout', $t, (string) $i));
        return $t;
    }
    private function concat(array $o): int { $f = []; foreach ($o as $t) foreach (T::$tab[$t][0] === 'concat' ? array_slice(T::$tab[$t], 1) : [$t] as $q) { $l = end($f); if ($f && T::isLit($l) && T::isLit($q) && str_starts_with(T::$tab[$l][1], 'string:') && str_starts_with(T::$tab[$q][1], 'string:')) { array_pop($f); $f[] = T::mk('litcat', $l, $q); } else $f[] = $q; } return count($f) === 1 && T::isLit($f[0]) ? $f[0] : T::mk('concat', ...$f); }
    public function bin(string $op, int $a, int $b): int {
        switch ($op) {
            case 'Identical': case 'NotIdentical':
                if ($a === $b && T::isLit($a)) $r = T::lit(true); elseif (T::isLit($a) && T::isLit($b)) $r = T::lit(false); else $r = T::mk('===', min($a, $b), max($a, $b));
                return $op === 'Identical' ? $r : T::mk('not', $r);
            case 'Equal': return T::mk('==', min($a, $b), max($a, $b)); case 'NotEqual': return T::mk('not', T::mk('==', min($a, $b), max($a, $b)));
            case 'Greater': return T::mk('<', $b, $a); case 'Smaller': return T::mk('<', $a, $b); case 'GreaterOrEqual': return T::mk('<=', $b, $a); case 'SmallerOrEqual': return T::mk('<=', $a, $b);
            case 'Concat': return $this->concat([$a, $b]); default: $t = T::mk("op$op", $a, $b); if ($op === 'Div' || $op === 'Mod') $this->warn[$t] = true; return $t;
        }
    }
}

final class Prover {
    public array $D = []; public array $badNames = []; public array $why = []; public array $loop = []; private array $choices = []; private int $ci = 0; private array $facts = []; private array $val = []; private int $steps = 0;
    private array $ro = []; private array $down = ['o' => [], 'n' => []]; private array $badCls = []; public int $paths = 0; public V $vo; public V $vn; private array $loopPairs = []; private int $loopId = 0; private array $refNames = [];
    public function __construct(public Rev $o, public Rev $n) {
        $this->vo = new V($o, '@old'); $this->vn = new V($n, '@new'); $this->vo->p = $this->vn->p = $this;
        foreach ([$o, $n] as $r) {
            foreach ($r->cls as $c => $k) {
                $cr = $k instanceof Stmt\Class_ && $k->isReadonly();
                foreach ($k->getProperties() as $p) foreach ($p->props as $q) $this->ro[$q->name->toString()] = ($this->ro[$q->name->toString()] ?? true) && ($cr || $p->isReadonly());
                foreach ($k->getMethods() as $m) foreach ($m->params as $q) { if ($q->isPromoted()) $this->ro[$q->var->name] = ($this->ro[$q->var->name] ?? true) && ($cr || $q->isReadonly()); if ($q->byRef) $this->refNames[strtolower($m->name->toString())] = true; }
                foreach ($r->ancestors($c) as $a) foreach ($k->getMethods() as $m) $this->down[$r === $o ? 'o' : 'n']["method:$a::" . $m->name->toString()]["method:$c::" . $m->name->toString()] = true;
            }
        }
        // an override that appears or disappears in an existing class changes dispatch
        foreach ([[$n, $o], [$o, $n]] as [$x, $y]) foreach ($x->m as $id => $_) if (!isset($y->m[$id]) && isset($y->cls[$x->owner[$id]])) { $nm = substr($id, strrpos($id, '::') + 2); if ($nm === '__construct') { $this->badCls[$x->owner[$id]] = true; continue; } foreach ([...$x->ancestors($x->owner[$id]), ...$y->ancestors($x->owner[$id])] as $k) if (isset($x->m["method:$k::$nm"]) || isset($y->m["method:$k::$nm"])) { $this->D[$id] = true; $this->why[$id] = 'override added or removed'; $this->badNames[strtolower($nm)] = true; } }
        foreach ($n->cls as $c => $_) if (isset($o->cls[$c]) && $this->shape($this->vo, $o, $c) !== $this->shape($this->vn, $n, $c)) $this->badCls[$c] = true;
    }
    private function shape(V $v, Rev $r, string $c): string { $k = $r->cls[$c]; $s = json_encode($r->sup[$c]); $e = []; $r->owner["class:$c"] = $c; $v->ctx = ["class:$c"]; foreach ($k->getProperties() as $p) $s .= $v->canon($p, $e); if ($k instanceof Stmt\Enum_) foreach ($k->stmts as $x) if ($x instanceof Stmt\EnumCase) $s .= $v->canon($x, $e); $v->ctx = []; return $s; }
    public function badClass(string $c): bool { return isset($this->badCls[$c]) || upgraded($c); }
    public function bad(string $id, Rev $r): bool { if (isset($this->D[$id]) || upgraded(substr($id, 7))) return true; foreach ($this->down[$r === $this->o ? 'o' : 'n'][$id] ?? [] as $x => $_) if (isset($this->D[$x])) return true; return false; }
    public function inlinable(string $id): bool { return isset($this->D[$id]) || !isset($this->o->m[$id]) || !isset($this->n->m[$id]); }
    public function immutable(string $p): bool { return $this->ro[$p] ?? false; }
    public function anySig(string $m, Rev $r, string $me): ?Stmt\ClassMethod { foreach ($r->calls[$me] ?? [] as $t => $_) if (str_ends_with($t, "::$m") && isset($r->m[$t])) return $r->m[$t]; return null; }
    public function refSig(string $m): ?callable { return isset($this->refNames[strtolower($m)]) ? static fn (int $i) => throw new Bail('by-ref method') : null; }
    public function tick(): void { if (++$this->steps > 400000) throw new Bail('budget'); }
    public function isNull(int $t): bool { return $this->decide($this->vo->bin('Identical', $t, T::lit(null))); }
    public function decide(int $t): bool {
        [$op] = $n = T::$tab[$t]; if ($op === 'not') return !$this->decide($n[1]); if ($op === 'lit' && str_starts_with($n[1], 'double')) throw new Bail('float truth'); if ($op === 'lit') return !in_array($n[1], ['boolean:false', 'NULL:NULL', 'integer:0', "string:''", "string:'0'"], true) ;
        if (in_array($op, ['new', 'closure', 'clone'], true)) return true; if (isset($this->facts[$t])) return $this->facts[$t];
        if ($op === '===') { foreach ([[1, 2], [2, 1]] as [$i, $j]) if (T::isLit($n[$j])) { if (isset($this->val[$n[$i]])) return $this->val[$n[$i]] === $n[$j]; if (in_array(T::$tab[$n[$i]][0], ['arr', 'store', 'push', 'new', 'closure', 'clone', 'concat', 'spreadin'], true) && T::$tab[$n[$j]][1] === 'NULL:NULL') return false; if ((in_array(T::$tab[$n[$i]][0], ['===', '==', '<', '<=', 'not', 'instanceof'], true) || (T::$tab[$n[$i]][0] === 'pure' && preg_match('/^(is_|str_contains|str_starts|str_ends|in_array|array_key_exists|array_is_list|ctype_)/', T::$tab[$n[$i]][1]))) && str_starts_with(T::$tab[$n[$j]][1], 'boolean')) return $this->decide($n[$i]) === (T::$tab[$n[$j]][1] === 'boolean:true'); } }
        elseif (isset($this->val[$t])) return $this->decide($this->val[$t]);
        $b = $this->choices[$this->ci] ??= true; $this->ci++; $this->facts[$t] = $b;
        if ($b && $op === '===') { if (T::isLit($n[2])) $this->val[$n[1]] = $n[2]; elseif (T::isLit($n[1])) $this->val[$n[2]] = $n[1]; } return $b;
    }
    private function norm(int $t): int { return $this->val[$t] ?? $t; }
    /** explore every joint path; $f returns the two outcomes. true = all equal */
    private function all(callable $f, int $cap): ?string {
        $this->choices = []; $n = 0; $this->steps = 0;
        do {
            if (++$n > $cap) return 'too many paths'; $this->ci = 0; $this->facts = $this->val = []; [$a, $b] = $f(); $this->paths++;
            if ($a !== $b) return 'outcome differs or cannot be matched';
            $this->choices = array_slice($this->choices, 0, $this->ci); while ($this->choices && end($this->choices) === false) array_pop($this->choices); if ($this->choices) $this->choices[count($this->choices) - 1] = false;
        } while ($this->choices); return null;
    }
    private function outcome(V $v, string $id, callable $body, array $env, int $H, array $keep): array {
        $v->env = $env; $v->H = $H; $v->ctx = [$id]; $v->depth = 0; $v->warn = [];
        try { $body($v); $r = ['end']; } catch (Ret $x) { $r = ['return', $this->norm($x->t)]; } catch (Thr $x) { $r = ['throw', $x->t]; } catch (Brk $x) { $r = [$x->k === 'continue' ? 'end' : 'break']; }
        $r[] = $v->H; foreach ($keep as $k) $r[] = isset($v->env[$k]) ? $this->norm($v->env[$k]) : -1; $w = []; foreach ($v->warn as $t => $_) if (($this->facts[$this->vo->bin('Identical', $t, T::lit(null))] ?? true) !== false) $w[] = $t; sort($w); $r[] = implode(',', $w); return $r;
    }
    private function sig(V $v, Stmt\ClassMethod $m, string $id): string { $v->ctx = [$id]; $x = []; $s = $m->isStatic() ? 's' : ''; foreach ($m->params as $q) $s .= $v->canon($q->type, $x) . ($q->byRef ? '&' : '') . ($q->variadic ? '...' : '') . $v->canon($q->default, $x) . ($q->isPromoted() ? "P{$q->var->name}" : '') . '|'; return $s . '>' . $v->canon($m->returnType, $x); }
    public function same(string $id): ?string {
        $a = $this->o->m[$id]; $b = $this->n->m[$id];
        try {
            if ($this->sig($this->vo, $a, $id) !== $this->sig($this->vn, $b, $id)) return 'interface';
            if ($a->stmts === null || $b->stmts === null) return $a->stmts === $b->stmts ? null : 'abstract';
            $x = $y = []; foreach ($a->params as $q) $x[$q->var->name] = count($x); foreach ($b->params as $q) $y[$q->var->name] = count($y); $this->vo->ctx = $this->vn->ctx = [$id];
            if ($this->vo->canon($a->stmts, $x) === $this->vn->canon($b->stmts, $y)) return null;
            $f = new PhpParser\NodeFinder(); $no = static fn ($n) => $n instanceof Expr\Yield_ || $n instanceof Expr\YieldFrom || $n instanceof Stmt\Static_ || $n instanceof Stmt\Goto_; if ($f->findFirst($a->stmts, $no) || $f->findFirst($b->stmts, $no)) return 'generator/static';
            $this->loop = []; $this->pairLoops($id, $a, $b); $eo = $en = ['this' => T::mk('this')]; $H = T::mk('H0'); $po = $pn = []; $ko = $kn = [];
            foreach ($a->params as $i => $q) { $eo[$q->var->name] = T::mk('arg', (string) $i); if ($q->byRef) $ko[] = $q->var->name; if ($q->isPromoted()) $po[] = [$q->var->name, $i]; } foreach ($b->params as $i => $q) { $en[$q->var->name] = T::mk('arg', (string) $i); if ($q->byRef) $kn[] = $q->var->name; if ($q->isPromoted()) $pn[] = [$q->var->name, $i]; }
            $h = static function (array $p) use ($H) { foreach ($p as [$n, $i]) $H = T::mk('put', $H, T::mk('this'), $n, T::mk('arg', (string) $i)); return $H; };
            return $this->all(function () use ($a, $b, $id, $eo, $en, $h, $po, $pn, $ko, $kn) { $fix = static function (array $r) { if ($r[0] === 'end') array_splice($r, 0, 1, ['return', T::lit(null)]); return $r; }; return [$fix($this->outcome($this->vo, $id, static fn (V $v) => $v->run($a->stmts), $eo, $h($po), $ko)), $fix($this->outcome($this->vn, $id, static fn (V $v) => $v->run($b->stmts), $en, $h($pn), $kn))]; }, 3000);
        } catch (Bail $x) { return 'unsupported: ' . $x->getMessage(); }
    }
    /** loops: same iteration input and equal body for one arbitrary step => same loop */
    private function pairLoops(string $id, Stmt\ClassMethod $a, Stmt\ClassMethod $b): void {
        $get = static function (Stmt\ClassMethod $m): array { $o = []; $w = static function ($n) use (&$w, &$o) { if (is_array($n)) { foreach ($n as $x) $w($x); return; } if (!$n instanceof Node || $n instanceof Expr\Closure || $n instanceof Expr\ArrowFunction || $n instanceof Stmt\ClassLike) return; foreach ($n->getSubNodeNames() as $s) $w($n->$s); if ($n instanceof Stmt\Foreach_ || $n instanceof Stmt\While_ || $n instanceof Stmt\For_) $o[] = $n; }; $w($m->stmts); return $o; };
        $used = []; $bs = $get($b);
        foreach ($get($a) as $x) foreach ($bs as $j => $y) { if (isset($used[$j]) || $x::class !== $y::class) continue; $r = $this->loopEq($id, $x, $y, $a, $b); if ($r) { $this->loop[spl_object_id($x)] = $this->loop[spl_object_id($y)] = $r; $used[$j] = true; break; } }
    }
    private function loopEq(string $id, Stmt $x, Stmt $y, Stmt\ClassMethod $ma, Stmt\ClassMethod $mb): ?array {
        $f = new PhpParser\NodeFinder(); $names = static fn (array $n) => array_fill_keys(array_map(static fn ($v) => $v->name, $f->find($n, static fn ($v) => $v instanceof Expr\Variable && is_string($v->name))), true); $cnt = static fn (array $n) => array_count_values(array_map(static fn ($v) => $v->name, $f->find($n, static fn ($v) => $v instanceof Expr\Variable && is_string($v->name))));
        $all = $names([$x]) + $names([$y]); unset($all['this']); $env = ['this' => T::mk('this')]; foreach ($all as $n => $_) $env[$n] = T::mk('var', (string) $n);
        $asg = V::assigned($x) + V::assigned($y); $ca = $cnt($ma->stmts); $cb = $cnt($mb->stmts); $la = $cnt([$x]); $lb = $cnt([$y]); $keep = [];
        foreach ($asg as $n => $_) if (($ca[$n] ?? 0) > ($la[$n] ?? 0) || ($cb[$n] ?? 0) > ($lb[$n] ?? 0)) $keep[$n] = true;
        foreach ([$ma, $mb] as $m) foreach ($m->params as $q) if ($q->byRef) return null;
        $body = static function (Stmt $s): callable { return static function (V $v) use ($s) {
            if ($s instanceof Stmt\Foreach_) { if ($s->byRef) throw new Bail('foreach ref'); if ($s->keyVar) $v->ev(new Expr\Assign($s->keyVar, new Expr\Variable("\0k"))); $v->ev(new Expr\Assign($s->valueVar, new Expr\Variable("\0v"))); $v->run($s->stmts); return; }
            $c = $s instanceof Stmt\While_ ? [$s->cond] : $s->cond; foreach ($c as $e) if (!$v->cond($e)) throw new Brk('exit'); try { $v->run($s->stmts); } catch (Brk $b) { if ($b->k !== 'continue') throw $b; } if ($s instanceof Stmt\For_) foreach ($s->loop as $e) $v->ev($e); }; };
        $env["\0k"] = T::mk('iterkey'); $env["\0v"] = T::mk('iterval');
        for ($round = 0; $round < 3; $round++) {
            $seen = []; $men = []; $k = array_map('strval', array_keys($keep));
            try { $r = $this->all(function () use ($x, $y, $id, $env, $k, $body, &$men, &$seen) { $p = $this->outcome($this->vo, $id, $body($x), $env, T::mk('Hl'), $k); $q = $this->outcome($this->vn, $id, $body($y), $env, T::mk('Hl'), $k); foreach ([...$p, ...$q, ...array_keys($this->facts)] as $t) if (is_int($t) && $t >= 0) T::mentions($t, $men, $seen); return [$p, $q]; }, 1500); } catch (Bail) { return null; }
            if ($r !== null) return null; $more = array_diff_key(array_intersect_key($men, $asg), $keep); if (!$more) return ['id' => 'L' . (++$this->loopId), 'in' => array_map('strval', array_keys($men)), 'out' => $k]; $keep += $more;
        }
        return null;
    }
    public function solve(): array {
        $com = array_keys(array_intersect_key($this->o->m, $this->n->m)); $callers = []; foreach ([[$this->o, 'o'], [$this->n, 'n']] as [$r, $s]) foreach ($r->calls as $a => $ts) foreach ($ts as $t => $_) { $callers[$t][$a] = true; foreach ($this->down[$s][$t] ?? [] as $x => $_2) $callers[$x][$a] = true; }
        $todo = array_fill_keys($com, true); $checked = 0;
        while ($todo) {
            $id = array_key_first($todo); unset($todo[$id]); if (isset($this->D[$id]) || !isset($this->o->m[$id], $this->n->m[$id])) continue; $checked++;
            $w = $this->same($id); if ($w === null && str_ends_with($id, '::__construct') && $this->badClass($this->o->owner[$id])) $w = 'class shape'; if ($w === null) continue;
            $this->D[$id] = true; $this->why[$id] = $w; $nm = strtolower(substr($id, strrpos($id, '::') + 2)); $isNew = !isset($this->badNames[$nm]); $this->badNames[$nm] = true;
            foreach ($callers[$id] ?? [] as $c => $_) $todo[$c] = true; if ($isNew) foreach ($com as $c) if (!isset($this->D[$c]) && (stripos($this->n->text[$c], ">$nm(") !== false)) $todo[$c] = true;
        }
        $text = array_values(array_filter($com, fn ($i) => $this->o->text[$i] !== $this->n->text[$i])); $canon = [];
        return ['common' => count($com), 'text_changed' => $text, 'proven_changed' => array_values(array_diff($text, array_keys($this->D))), 'not_proven' => $this->why, 'added' => array_values(array_diff(array_keys($this->n->m), $com)), 'removed' => array_values(array_diff(array_keys($this->o->m), $com)), 'checks' => $checked, 'paths' => $this->paths];
    }
}
$p = new Prover(new Rev($oldDir, $oldGraph), new Rev($newDir, $newGraph));
echo json_encode($p->solve(), JSON_UNESCAPED_SLASHES), "\n";
