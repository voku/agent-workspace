# Third-party notices

This repository is released under the MIT License (see [LICENSE](LICENSE)). This file says what in the
native app comes from others, and what a build of the native app contains or needs. It is not legal advice.

## Blood: the source in `app/`

`app/` is adapted from `apps/bterm` of [anomalyco/blood](https://github.com/anomalyco/blood) at
commit `b50cd0cb5dcf8ec8863dda5ceb5455635fd269f3`, and has been modified. The first commit that
touches `app/` holds the upstream files unchanged, so `git log app/` shows every change made here.
Changes that upstream made to these files up to commit `c28f09053cb2fdabfd3bd6ee6aa8222ad3614309`
were merged later.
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
  So the notice above is the only one that the source taken from Blood needs.
- `app/themes.blood` holds colour values for well-known community themes (Catppuccin, Dracula,
  Gruvbox, Nord, Solarized, Tokyo Night and others) as upstream ships them. Upstream names no
  separate source or licence for them. The theme names belong to their projects.
- Blood's icons and its product name "Blood Terminal" are not used. The icons are in the history
  only, in the unchanged baseline commit. The MIT License covers copyright, not names or marks.

## Diffglass: finding moved code

`app/moved_code.blood` and some cases in `app/moved_code_tests.blood` are adapted from `src/core/moved.blood` and
`moved_tests.blood` of [codeatspeed/diffglass](https://github.com/codeatspeed/diffglass) at commit
`b2522299c61110d44171994fc3e1934df8632e3e`, and have been modified. Diffglass is under the MIT License:

```
MIT License

Copyright (c) 2026 codeatspeed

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

## Blood: `pkg/` and what is compiled into a binary

`pkg/` is not committed. `bin/blood-setup` copies it unchanged from commit
`c28f09053cb2fdabfd3bd6ee6aa8222ad3614309`, pinned in `blood-pins.env`. A built binary
statically contains Blood's runtime and standard library (compiler release 0.0.30) and the `pkg/`
packages the app uses (`ui`, `ui.terminal`, `ui.desktop`, `vt`, `pty`, `http` and what they need).

That code includes third-party work: Unicode data, tables derived from Ghostty, generated
wayland-protocols and wlr-protocols stubs, number formatting from Żmij and Dragonbox, FDLIBM, and
more. Blood documents all of it in two files, which are identical in the 0.0.30 release archive
and at the pinned commit:

- [THIRD-PARTY-NOTICES.md](https://github.com/anomalyco/blood/blob/c28f09053cb2fdabfd3bd6ee6aa8222ad3614309/THIRD-PARTY-NOTICES.md)
- [UNICODE-LICENSE.txt](https://github.com/anomalyco/blood/blob/c28f09053cb2fdabfd3bd6ee6aa8222ad3614309/UNICODE-LICENSE.txt)

Whoever passes on a copy of `pkg/` or a built binary must pass on Blood's
[LICENSE](https://github.com/anomalyco/blood/blob/c28f09053cb2fdabfd3bd6ee6aa8222ad3614309/LICENSE) and these two files with it, unchanged. After `bin/blood-setup` they are in
`~/.blood/toolchains/v0.0.30/`. The same texts, taken from the pinned commit, are in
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

## Landing page

`site/font/` holds Schibsted Grotesk (SIL Open Font License 1.1, text in `site/font/OFL.txt`), taken unchanged from
`@fontsource-variable/schibsted-grotesk` 6.0.2. Only the page uses it, not the app.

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

## Bundled Agent Loop

`bin/stage-bundle` puts the standalone archive of `voku/agent-loop` (MIT) beside the app, unchanged. The release and its
SHA-256 are in `blood-pins.env`. The archive holds `agent-loop.phar` with its Composer packages and a static PHP. Their
licences and notices, with those of the libraries linked into that PHP, are in its own `THIRD_PARTY_NOTICES.md`, which
stays beside them in `agent-workspace-runtime/`. Since 0.26.10 that includes the code PHP itself ships (PCRE2, libmagic,
libmbfl and others) and LLVM's runtime libraries. `voku/portable-utf8` and `voku/portable-utf8-emoji-data` are
dual-licensed; they are taken under Apache-2.0.

CI stages this on its runner to test it and uploads only the logs and screenshots.
