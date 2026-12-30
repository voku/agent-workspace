# Licence texts

The licence texts and notices that a native binary has to carry. `bin/fetch-licences`
writes them from the pinned upstream sources named in `MANIFEST.json`, and
`bin/check-licences` fails if a committed file is missing or changed. `bin/stage-bundle`
copies this directory beside the binary.

`native/` has Blood's licence and notices from the pinned commit, and wgpu-native's MIT
and Apache-2.0 texts with the notices of its crates from the pinned tag.

The bundled Agent Loop is not covered here: its archive has the licences of its packages,
of PHP and of PHP's libraries in `agent-workspace-runtime/THIRD_PARTY_NOTICES.md`.
