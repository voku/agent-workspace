<?php
// Declarations of PHP files read from stdin: each job is "<id>\n<length>\n<bytes>". Prints {"id":…, "d": {name: hash}, "u": [names used]}
require '/home/user/agent-workspace/packages/agent-loop/vendor/autoload.php';
use PhpParser\Node; use PhpParser\NodeTraverser; use PhpParser\NodeVisitorAbstract; use PhpParser\ParserFactory; use PhpParser\PrettyPrinter\Standard;
$parser = (new ParserFactory())->createForNewestSupportedVersion(); $print = new Standard();
while (($id = fgets(STDIN)) !== false) {
    $len = (int) fgets(STDIN); $code = ''; while (strlen($code) < $len) { $code .= fread(STDIN, $len - strlen($code)); }
    $out = ['id' => trim($id), 'd' => [], 'u' => []];
    try { $ast = $parser->parse($code) ?? []; } catch (Throwable $e) { $out['err'] = $e->getMessage(); echo json_encode($out), "\n"; continue; }
    $tr = new NodeTraverser(); $tr->addVisitor(new PhpParser\NodeVisitor\NameResolver());
    $tr->addVisitor($v = new class($print) extends NodeVisitorAbstract {
        public array $d = []; private array $cls = [];
        public function __construct(private Standard $p) {}
        private function used(Node $n): array {
            $u = []; $f = new PhpParser\NodeFinder();
            foreach ($f->find([$n], static fn (Node $x): bool => true) as $x) {
                if (($x instanceof Node\Expr\MethodCall || $x instanceof Node\Expr\NullsafeMethodCall || $x instanceof Node\Expr\StaticCall) && $x->name instanceof Node\Identifier) { $u['m:' . strtolower($x->name->name)] = 1; }
                if (($x instanceof Node\Expr\PropertyFetch || $x instanceof Node\Expr\NullsafePropertyFetch) && $x->name instanceof Node\Identifier) { $u['p:' . $x->name->name] = 1; }
                if ($x instanceof Node\Expr\StaticPropertyFetch && $x->name instanceof Node\VarLikeIdentifier) { $u['p:' . $x->name->name] = 1; }
                if ($x instanceof Node\Expr\ClassConstFetch && $x->name instanceof Node\Identifier && $x->name->name !== 'class') { $u['c:' . ($x->class instanceof Node\Name ? $x->class->getLast() : '?') . '::' . $x->name->name] = 1; }
                if ($x instanceof Node\Expr\New_ && $x->class instanceof Node\Name) { $u['n:' . $x->class->getLast()] = 1; }
            }
            return array_keys($u);
        }
        public function enterNode(Node $n) {
            if ($n instanceof Node\Stmt\ClassLike) {
                $c = $n->namespacedName?->toString() ?? 'anonymous'; $this->cls[] = $c; $s = substr($c, (int) strrpos('\\' . $c, '\\'));
                $this->d["h:$c"] = [md5(implode('|', [get_class($n), ($n->extends ?? null) instanceof Node\Name ? $n->extends->toString() : json_encode(array_map(static fn ($x) => $x->toString(), (array) ($n->extends ?? []))), implode(',', array_map(static fn ($x) => $x->toString(), $n->implements ?? []))])), ["n:$s"], []];
                foreach ($n->stmts as $m) {
                    $b = clone $m; $b->setAttribute('comments', []);
                    if ($m instanceof Node\Stmt\ClassMethod) { $this->d["m:$c::" . $m->name->name] = [md5($this->p->prettyPrint([$b])), strtolower($m->name->name) === '__construct' ? ["n:$s"] : ['m:' . strtolower($m->name->name)], $this->used($m)]; }
                    elseif ($m instanceof Node\Stmt\Property) { foreach ($m->props as $q) { $this->d["p:$c::" . $q->name->name] = [md5($this->p->prettyPrint([$b])), ['p:' . $q->name->name], $this->used($m)]; } }
                    elseif ($m instanceof Node\Stmt\ClassConst) { foreach ($m->consts as $q) { $this->d["c:$c::" . $q->name->name] = [md5($m->flags . '|' . ($m->type === null ? '' : $this->p->prettyPrint([$m->type])) . '|' . $this->p->prettyPrintExpr($q->value)), ["c:$s::" . $q->name->name, 'c:self::' . $q->name->name, 'c:static::' . $q->name->name], $this->used($m)]; } }
                    elseif ($m instanceof Node\Stmt\EnumCase) { $this->d["c:$c::" . $m->name->name] = [md5($m->expr ? $this->p->prettyPrintExpr($m->expr) : ''), ["c:$s::" . $m->name->name, 'c:self::' . $m->name->name], []]; }
                }
            }
            return null;
        }
        public function leaveNode(Node $n) { if ($n instanceof Node\Stmt\ClassLike) { array_pop($this->cls); } return null; }
    });
    $tr->traverse($ast); $out['d'] = $v->d; echo json_encode($out), "\n";
}
