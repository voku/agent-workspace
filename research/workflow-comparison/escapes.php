<?php
// How many string literals in real PHP hide a letter, digit or _ of a plain identifier behind an escape?
$files=0;$strings=0;$hits=[];
foreach (array_slice($argv,1) as $root) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $f) {
  if (!$f->isFile() || $f->isLink() || $f->getExtension()!=='php' || $f->getSize()>2e6) continue;
  $files++; $src=file_get_contents((string)$f);
  foreach (@token_get_all($src) as $t) {
    if (!is_array($t) || $t[0]!==T_CONSTANT_ENCAPSED_STRING) continue; $strings++;
    if ($t[1][0]!=='"' || !preg_match('/\\\\(?:[0-7]{1,3}|x[0-9a-f]{1,2}|u\{[0-9a-f]+\})/i',$t[1])) continue;
    $v=preg_replace_callback('/\\\\(?:([0-7]{1,3})|x([0-9a-f]{1,2})|u\{([0-9a-f]+)\})/i', fn($m)=>isset($m[3])&&$m[3]!==''?mb_chr(hexdec($m[3])):(isset($m[2])&&$m[2]!==''?chr(hexdec($m[2])):chr(octdec($m[1])&255)), substr($t[1],1,-1));
    if (preg_match('/^(?:[A-Za-z_\\\\][A-Za-z0-9_\\\\]*::)?[A-Za-z_][A-Za-z0-9_]*$/D',(string)$v)) $hits[]="$f:$t[2] $t[1]";
  }
}
echo "$files files, $strings strings, ",count($hits)," identifiers written with escapes\n"; foreach (array_slice($hits,0,15) as $h) echo "  $h\n";
