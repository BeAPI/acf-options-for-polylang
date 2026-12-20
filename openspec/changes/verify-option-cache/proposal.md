## Why

F5 adds a per-language choice lookup to option reads. The existing SQL assertions
only recognize page-prefixed keys, and the original benchmark disables localization
along with batching. Neither isolates the cost of preloading after F5.

## What Changes

- Specify when option values and ACF references can be prefetched.
- Exercise batch boundaries, site switches, admin reads and F5 choices through WordPress.
- Compare identical localized requests with the two preloading hooks on and off.
- Include functional PHPUnit tests in the Clover report uploaded to Codecov.

## Impact

Tests, benchmark fixtures and CI only. No plugin runtime changes or coverage threshold.
