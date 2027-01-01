<?php
if (is_string($m=getenv('EXPJ_MUTANT')) && $m!=='' && !(new ReflectionFunction('getenv'))->isDeprecated()) { require_once $m; }
