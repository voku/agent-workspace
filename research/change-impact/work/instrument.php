<?php
/** instrument.php VENDOR DIR : wrap every method body in DIR/src in place, without moving any line */
use PhpParser\Node; use PhpParser\Node\Expr; use PhpParser\Node\Stmt; require $argv[1] . '/autoload.php';
$p = (new PhpParser\ParserFactory())->createForNewestSupportedVersion(); $n = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[2] . '/src', FilesystemIterator::SKIP_DOTS)) as $f) {
    if ($f->getExtension() !== 'php') continue; $src = file_get_contents($f->getPathname()); $ast = (new PhpParser\NodeTraverser(new PhpParser\NodeVisitor\NameResolver()))->traverse($p->parse($src)); $ed = [];
    foreach ((new PhpParser\NodeFinder())->findInstanceOf($ast, Stmt\ClassLike::class) as $c) { if (!isset($c->namespacedName)) continue; foreach ($c->getMethods() as $m) {
        if ($m->stmts === null || $m->byRef || $m->returnType instanceof Node\Identifier && $m->returnType->name === 'never') continue; $rets = []; $gen = false;
        $w = static function ($x) use (&$w, &$rets, &$gen) { if (is_array($x)) { array_map($w, $x); return; } if (!$x instanceof Node || $x instanceof Expr\Closure || $x instanceof Expr\ArrowFunction || $x instanceof Stmt\ClassLike) return; if ($x instanceof Expr\Yield_ || $x instanceof Expr\YieldFrom) $gen = true; if ($x instanceof Stmt\Return_) $rets[] = $x; foreach ($x->getSubNodeNames() as $s) $w($x->$s); }; $w($m->stmts); if ($gen) continue;
        $id = var_export('method:' . $c->namespacedName->toString() . '::' . $m->name->toString(), true); $as = $rf = []; foreach ($m->params as $q) { $as[] = '$' . $q->var->name; if ($q->byRef) $rf[] = '$' . $q->var->name; } $rf = '[' . implode(',', $rf) . ']';
        $end = $m->getEndFilePos(); $open = strpos($src, '{', $m->returnType ? $m->returnType->getEndFilePos() : ($m->params ? end($m->params)->getEndFilePos() : $m->name->getEndFilePos())); if ($m->stmts && $open > $m->stmts[0]->getStartFilePos()) throw new Exception("brace $id");
        $ed[$open + 1] = ' $__ab = \AbTrace::in(' . $id . ', ' . ($m->isStatic() ? 'null' : '$this') . ', [' . implode(',', $as) . ']); try { '; $ed[$end] = " \\AbTrace::out(\$__ab, null, $rf); } catch (\\Throwable \$__e) { throw \\AbTrace::ex(\$__ab, \$__e); } ";
        foreach ($rets as $r) { if ($r->expr === null) { $ed[$r->getStartFilePos()] = "{ \\AbTrace::out(\$__ab, null, $rf); "; $ed[$r->getEndFilePos() + 1] = ' }' . ($ed[$r->getEndFilePos() + 1] ?? ''); } else { $ed[$r->expr->getStartFilePos()] = '\AbTrace::out($__ab, '; $ed[$r->expr->getEndFilePos() + 1] = ", $rf)"; } } $n++;
    } }
    krsort($ed); foreach ($ed as $at => $t) $src = substr($src, 0, $at) . $t . substr($src, $at); file_put_contents($f->getPathname(), $src);
}
echo $n, "\n";
