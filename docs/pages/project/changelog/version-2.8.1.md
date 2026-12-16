# Changelog 2.8.1 — 16th of December 2026

!!! info inline end "[See release on GitHub]"
    [See release on GitHub]: https://github.com/CuyZ/Valinor/releases/tag/2.8.1

## Notable changes

**Security fix: key collision check bypassed depending on key order**

When key converters are used, two source keys converting to the same key must
raise a `KeysCollision` error. This check was skipped when the key already in
its final form came first, letting a later variant silently overwrite its value.
Applications mapping untrusted input with key converters should upgrade.

See: [GHSA-q5qq-3rwr-cmp5](https://github.com/CuyZ/Valinor/security/advisories/GHSA-q5qq-3rwr-cmp5)

### Bug Fixes

* Detect key collision when unchanged key precedes converted one ([3e2b72](https://github.com/CuyZ/Valinor/commit/3e2b72357a63353a4a7ec8721439cf7a01e28628))
