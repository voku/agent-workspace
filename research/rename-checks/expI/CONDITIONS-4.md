# Version 4: only condition C changed

Reading the code and a first trial with many kinds of callables (`MORE=1`, seed 901) showed two holes in **C**:
- a text such as `'::m'` or `'%s::m'` that is only a part of the callable (`Foo::class . '::m'`, `sprintf('%s::m', $c)`);
- `[__CLASS__, 'm']`.

Now a text that ends in `::name` is taken for a certain class only if it is the whole text `Class::name` and nothing is
joined to it. `__CLASS__` is the class around it. Everything else stops the rename as it does today.

The generator got more features (`MORE=1`): enums with interfaces and traits, `__call` and `__callStatic`, and callables as
arrays, texts, joined texts, `sprintf`, `array_map`, `__CLASS__`, `static::class`. Without `MORE=1` it makes the same
programs as before (checked with seed 200). Reflection is left out: agent-map says that it does not see it.

Test: new programs, seeds from 300, with `MORE=1`: +GTKD, +C and +GTKDC.
