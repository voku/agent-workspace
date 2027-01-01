<?php // mutate.php VENDOR SRCDIR OUTDIR SEED PROB : one fault in each of many methods; prints id => description
use PhpParser\Node; use PhpParser\Node\Expr; use PhpParser\Node\Stmt; require $argv[1] . '/autoload.php'; mt_srand((int) $argv[4]); $P = (float) $argv[5]; $log = []; $want = $argv[6] ?? null; // one method only
$p = (new PhpParser\ParserFactory())->createForNewestSupportedVersion(); $F = new PhpParser\NodeFinder();
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[2] . '/src', FilesystemIterator::SKIP_DOTS)) as $f) {
    if ($f->getExtension() !== 'php') continue; $src = file_get_contents($f->getPathname()); $ast = (new PhpParser\NodeTraverser(new PhpParser\NodeVisitor\NameResolver()))->traverse($p->parse($src)); $ed = [];
    $t = static fn ($n) => substr($src, $n->getStartFilePos(), $n->getEndFilePos() - $n->getStartFilePos() + 1);
    foreach ($F->findInstanceOf($ast, Stmt\ClassLike::class) as $c) { if (!isset($c->namespacedName)) continue; foreach ($c->getMethods() as $m) {
        if (!$m->stmts || ($want !== null ? 'method:' . $c->namespacedName->toString() . '::' . $m->name->toString() !== $want : mt_rand() / mt_getrandmax() > $P)) continue; $o = [];
        foreach ($F->find($m->stmts, static fn ($n) => true) as $n) {
            $s = $n->getStartFilePos(); $e = $n->getEndFilePos() + 1; $sw = ['Identical' => ['===', '!=='], 'NotIdentical' => ['!==', '==='], 'Smaller' => ['<', '<='], 'Greater' => ['>', '>='], 'BooleanAnd' => ['&&', '||'], 'BooleanOr' => ['||', '&&'], 'Plus' => ['+', '-'], 'Coalesce' => ['??', '?:']];
            if ($n instanceof Expr\BinaryOp && isset($sw[$k = substr($n->getType(), 14)])) $o[] = [$s, $e, $t($n->left) . ' ' . $sw[$k][1] . ' ' . $t($n->right), "$k -> {$sw[$k][1]}"];
            if ($n instanceof Expr\BooleanNot) $o[] = [$s, $e, '(' . $t($n->expr) . ')', 'drop !'];
            if ($n instanceof Node\Scalar\Int_) $o[] = [$s, $e, (string) ($n->value + 1), "int {$n->value}+1"];
            if ($n instanceof Expr\ConstFetch && in_array(strtolower($n->name->toString()), ['true', 'false'])) $o[] = [$s, $e, strtolower($n->name->toString()) === 'true' ? 'false' : 'true', 'flip bool'];
            if ($n instanceof Stmt\Expression) $o[] = [$s, $e, ';', 'delete: ' . substr(preg_replace('/\s+/', ' ', $t($n)), 0, 90)];
            if ($n instanceof Stmt\If_ && !$n->else && !$n->elseifs) $o[] = [$s, $e, ';', 'delete if: ' . substr(preg_replace('/\s+/', ' ', $t($n)), 0, 90)];
            foreach (['stmts'] as $q) if (isset($n->$q) && is_array($n->$q)) for ($i = 0; $i + 1 < count($n->$q); $i++) if ($n->$q[$i] instanceof Stmt\Expression && $n->$q[$i + 1] instanceof Stmt\Expression) $o[] = [$n->$q[$i]->getStartFilePos(), $n->$q[$i + 1]->getEndFilePos() + 1, $t($n->$q[$i + 1]) . ' ' . $t($n->$q[$i]), 'swap: ' . substr(preg_replace('/\s+/', ' ', $t($n->$q[$i]) . ' <> ' . $t($n->$q[$i + 1])), 0, 150)];
        }
        if (!$o) continue; $x = $o[mt_rand(0, count($o) - 1)]; $ed[$x[0]] = $x; $log['method:' . $c->namespacedName->toString() . '::' . $m->name->toString()] = $x[3];
    } }
    krsort($ed); foreach ($ed as [$a, $b, $n]) $src = substr($src, 0, $a) . $n . substr($src, $b); $out = $argv[3] . substr($f->getPathname(), strlen($argv[2])); @mkdir(dirname($out), 0777, true); file_put_contents($out, $src);
}
echo json_encode($log);
