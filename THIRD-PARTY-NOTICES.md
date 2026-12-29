# Third-party notices

This repository is released under the MIT License (see [LICENSE](LICENSE)). The native app and any
staged portable runtime use the same MIT distribution policy. This file says what in it comes from
others, and what a build of the native app contains or needs. It is not legal advice.

## Blood: the source in `app/`

`app/` is adapted from `apps/bterm` of [anomalyco/blood](https://github.com/anomalyco/blood) at
commit `b50cd0cb5dcf8ec8863dda5ceb5455635fd269f3`, and has been modified. The first commit that
touches `app/` holds the upstream files unchanged, so `git log app/` shows every change made here.
Blood is under the MIT License:

```
MIT License

Copyright (c) 2026 Anomaly

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

What the adapted sources contain, checked against that commit:

- Blood's own [THIRD-PARTY-NOTICES.md](https://github.com/anomalyco/blood/blob/b50cd0cb5dcf8ec8863dda5ceb5455635fd269f3/THIRD-PARTY-NOTICES.md) lists no file under `apps/bterm`.
  The works it covers are in Blood's `std`, compiler and `pkg/`, none of which is committed here.
  So the notice above is the only one that the source in this repository needs.
- `app/themes.blood` holds colour values for well-known community themes (Catppuccin, Dracula,
  Gruvbox, Nord, Solarized, Tokyo Night and others) as upstream ships them. Upstream names no
  separate source or licence for them. The theme names belong to their projects.
- Blood's icons and its product name "Blood Terminal" are not used. The icons are in the history
  only, in the unchanged baseline commit. The MIT License covers copyright, not names or marks.

## Blood: `pkg/` and what is compiled into a binary

`pkg/` is not committed. `bin/blood-setup` copies it unchanged from the commit above. A built
binary statically contains Blood's runtime and standard library (compiler release 0.0.26) and the
`pkg/` packages the app uses (`ui`, `ui.terminal`, `ui.desktop`, `vt`, `pty`, `http` and what
they need).

That code includes third-party work: Unicode data, tables derived from Ghostty, generated
wayland-protocols and wlr-protocols stubs, number formatting from Żmij and Dragonbox, FDLIBM, and
more. Blood documents all of it in two files, which are identical in the 0.0.26 release archive
and at the pinned commit:

- [THIRD-PARTY-NOTICES.md](https://github.com/anomalyco/blood/blob/b50cd0cb5dcf8ec8863dda5ceb5455635fd269f3/THIRD-PARTY-NOTICES.md)
- [UNICODE-LICENSE.txt](https://github.com/anomalyco/blood/blob/b50cd0cb5dcf8ec8863dda5ceb5455635fd269f3/UNICODE-LICENSE.txt)

Whoever passes on a copy of `pkg/` or a built binary must pass on Blood's
[LICENSE](https://github.com/anomalyco/blood/blob/b50cd0cb5dcf8ec8863dda5ceb5455635fd269f3/LICENSE) and these two files with it, unchanged. After `bin/blood-setup` they are in
`~/.blood/toolchains/v0.0.26/`. The same texts, taken from the pinned commit, are in
`licenses/native/blood/`.

## Libraries a Linux binary loads at run time

The binary links these dynamically. None of them is part of this repository.

| Library | Licence | Source |
|---|---|---|
| wgpu-native v29.0.1.1 (`libwgpu_native.so`) | MIT or Apache-2.0, Copyright (c) 2021 The gfx-rs developers | <https://github.com/gfx-rs/wgpu-native> |
| HarfBuzz | MIT-style ("Old MIT") | <https://github.com/harfbuzz/harfbuzz> |
| FreeType | FreeType License (FTL) or GPL-2.0 | <https://freetype.org> |
| Fontconfig | MIT-style (HPND-sell-variant) | <https://www.freedesktop.org/wiki/Software/fontconfig/> |
| libwayland-client | MIT | <https://gitlab.freedesktop.org/wayland/wayland> |
| libxkbcommon | MIT | <https://xkbcommon.org> |
| libxcb, libxcb-randr | MIT | <https://xcb.freedesktop.org> |
| glibc (`libc`, `libm`) | LGPL-2.1-or-later | <https://www.gnu.org/software/libc/> |

wgpu-native loads the system's Vulkan driver. In CI that is Mesa's software driver lavapipe (MIT
and other permissive licences, <https://mesa3d.org>). Text is drawn with a system font found
through Fontconfig. No driver and no font is bundled.

## Binaries

No binaries are distributed yet. The release policy for a native binary, when one is shipped, is
MIT, matching this repository's [LICENSE](LICENSE). CI builds one to test it and uploads only
screenshots, logs and build metadata.

A binary that others can run has to bring `libwgpu_native.so`, because no distribution packages
it. The notices that binary needs are in `licenses/native/`:

- wgpu-native's `LICENSE.MIT` and `LICENSE.APACHE` from the v29.0.1.1 tag. The release zip
  contains no licence file. No single licence was chosen, so both texts travel with the notices.
- The notices of the Rust crates named by that tag's `Cargo.lock`.
- Blood's `LICENSE`, `THIRD-PARTY-NOTICES.md` and `UNICODE-LICENSE.txt`, and this file.

If any of the distribution libraries in the table is bundled as well, its licence text still has
to be added. The FTL also asks for a credit to the FreeType Project in the documentation. Those
libraries are loaded from the system and are not bundled.

## Portable PHP runtime proof

`runtime/php-pins.env` records the [StaticPHP](https://static-php.dev/) Linux common CLI archive
`php-8.4.29-cli-linux-x86_64.tar.gz`, SHA-256
`eaad49ed9642cd35fb124d06836da4af92869c34edc6ea97227fd6140bc5367f`, PHP 8.4.29 built with
StaticPHP 3.0.2.

- PHP 8.4.29 is under the [PHP License, version 3.01](https://www.php.net/license/3_01.txt).
- StaticPHP itself ([crazywhalecc/static-php-cli](https://github.com/crazywhalecc/static-php-cli))
  is under the MIT License.
- The locked owner CLI is `voku/agent-loop` 0.24.14 (MIT) and the packages in
  `runtime/composer.lock`. The chosen licence of every locked package is recorded in
  `runtime/lock-licences.json`. Most of those packages are MIT; `nikic/php-parser` is BSD-3-Clause;
  `voku/simple-php-code-parser` is Apache-2.0.
- `voku/portable-utf8` 7.2.5 is dual-licensed `(Apache-2.0 or GPL-2.0)`. The chosen licence is
  Apache-2.0.
- `voku/portable-utf8-emoji-data` 1.1.1 is dual-licensed `(Apache-2.0 OR GPL-2.0-only)`. The
  chosen licence is Apache-2.0.

The staged runtime, when it is distributed, is released under the same MIT policy as this
repository. Apache-2.0 requires that the Apache-2.0 licence text and any NOTICE file from those
packages accompany the distribution.

The archive and the locked Composer dependency installation are staged only on CI runners; their
evidence (not their binaries) is uploaded. Staging copies `licenses/` beside the runtime. That
directory holds the PHP License 3.01, StaticPHP's MIT notice, the notices of libraries statically
linked into the pinned archive, and every Composer package licence from the lock, including the
Apache-2.0 texts and NOTICE files. `bin/check-licences` fails if any lock package has no staged
licence file. The StaticPHP dump is used only while `version_84.json` still names the pinned
archive digest and the dump is from that build day. Review the bundled build's source and
security update policy before a public release.
