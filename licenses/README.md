# Licence texts

These files are the licence texts and NOTICE files that a staged portable
runtime or a native binary has to carry. `bin/fetch-licences` writes them from
the pinned upstream sources named in `MANIFEST.json`. `bin/check-licences`
fails if a committed file is missing or changed, or if any package in
`runtime/composer.lock` has no licence file. Staging copies this directory
beside the runtime.

| Directory | What it covers |
|---|---|
| `php/` | PHP License 3.01 from the `php-8.4.29` tag, the bundled third-party licences in that tag, and the PCRE2 10.44 licence |
| `staticphp/` | StaticPHP's MIT notice from builder commit `94b63a7`, and the library notices for the pinned archive |
| `composer/` | Every lock package, including the Apache-2.0 texts and the NOTICE files |
| `native/` | Blood's licence and notices from the pinned commit, and wgpu-native's MIT and Apache-2.0 texts plus crate notices from the `v29.0.1.1` tag |

The StaticPHP library dump is used only while `version_84.json` still names the
pinned archive digest and the dump timestamp is from that build day. GMP's dump
is only a pointer, so the full GMP 6.3.0 licence texts are included as well.
