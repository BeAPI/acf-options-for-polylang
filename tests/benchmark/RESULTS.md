# ACF option reads on WordPress 7.2

The largest reproducible overhead was fallback to shared values. With 24
missing English translations the ACF block ran **48 more SQL queries** on
every measured request. Its median paired cost was **10.34 ms**. When all
24 translations were present, the additional cost was **1.82 ms** with no
extra queries. The baseline uses shared values with the target plugin disabled.

## Measurements

Times are milliseconds. Each pair uses the same page ID and content. The
two values in each cell are plugin off / on. SQL counts apply only to the
measured field reads. Full HTTP timings include WordPress and theme rendering.

| Reads per request | ACF p50 | ACF p95 | SQL p50 | HTTP p50 | HTTP p95 |
| --- | ---: | ---: | ---: | ---: | ---: |
| Control | 0.00 / 0.00 | 0.00 / 0.00 | 0 / 0 | 113.36 / 111.95 | 180.06 / 153.51 |
| 12 post fields | 1.16 / 1.50 | 2.19 / 2.75 | 1 / 1 | 113.29 / 109.47 | 189.23 / 196.43 |
| 24 translated options | 9.15 / 10.75 | 18.07 / 15.73 | 48 / 48 | 124.40 / 127.04 | 226.90 / 224.08 |
| 24 missing translations | 9.06 / 18.43 | 23.37 / 26.63 | 48 / 96 | 121.84 / 135.08 | 196.33 / 235.32 |
| 48 options and 10 repeater rows | 41.50 / 55.08 | 59.05 / 76.40 | 188 / 236 | 149.24 / 170.08 | 215.80 / 238.01 |
| 24 translated options read five times | 11.17 / 15.18 | 17.67 / 24.21 | 48 / 48 | 125.97 / 131.47 | 188.20 / 220.75 |

For the missing-translation scenario the plugin was slower in 57/60 field
measurements and 44/60 HTTP pairs. The median of paired HTTP differences was
+12.29 ms. For the mixed scenario it was +16.72 ms, with 43/60 slower HTTP
pairs. The control had 27/60 slower HTTP pairs and a median difference of
−1.26 ms. Small changes in whole-page latency are difficult to distinguish
from the variation between requests. See [the recorded summaries](baseline.jsonl).

## Why fallback costs more

A separate SQL trace showed two indexed option lookups for a translated
field, one for the ACF field key and one for the value. For an absent
translation the same API call read these four option names in order.

1. `_bench-1_en_US_bench_25`
2. `_bench-1_bench_25`
3. `bench-1_en_US_bench_25`
4. `bench-1_bench_25`

The two extra reads supply the shared reference and value. See
`Main::get_default_reference()` and `Main::get_default_value()`. The mixed
case also has exactly 24 untranslated fields. Repeated reads within the same
request did not add SQL. A useful next experiment is to batch-prime the
localized and shared option keys for known groups, then repeat these tests
including explicit false, deletion, exclusions and nested language switches.

## Scope

- Plugin based on `451f040`, including the exclusion fix `5c82e0d`.
- PHP 8.6.1, Apache, WordPress 7.2, ACF Pro 6.8.13.1, Polylang 3.9.3,
  WPGraphQL 2.32.0, MariaDB 11.4.14 in memory. No persistent object cache.
- 100 custom option pages, 2,500 posts, 42,600 non-autoloaded option rows,
  60,000 ACF post metadata rows including references. Synthetic, uncompressed
  text and relationships were inserted with the WordPress and ACF APIs.
- [Run the benchmark](../../TESTING.md#performance-benchmark) with 60 pairs.
  Six scenarios produced 720 measured requests after 60 warm-ups.
  The runner alternates order and checks content, language and storage keys.
- This is a sequential warm-cache read benchmark on one machine. It does
  not measure write throughput, concurrent traffic, cold I/O or a specific
  production deployment. A single dataset cannot establish how cost scales
  with database size.
