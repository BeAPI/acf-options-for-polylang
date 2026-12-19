# ACF option reads before and after batching

With 24 missing translations, batching reduced the median time spent reading
fields by **63.5%** and the SQL count from **96 to 8**. The mixed page used
**41 queries instead of 236** for its ACF reads, including related posts.

## Same benchmark, two revisions

The [original reference](RESULTS.md) is preserved. To control for changes
between sessions, the exact [benchmark](../../TESTING.md#performance-benchmark)
was run twice on the same live dataset, first with [0afad32](before-batching.jsonl)
and then with [4c196b1](after-batching.jsonl). Each run alternated plugin off
and on for 60 pairs per scenario after five warm-up pairs. The tables compare
the plugin-on samples. Each cell shows **before / after** in milliseconds or
SQL queries. The JSONL summaries also include the plugin-off controls.

| Reads per request | SQL in ACF block | ACF p50 | ACF p95 | Change in ACF p50 |
| --- | ---: | ---: | ---: | ---: |
| Control | 0 / 0 | 0.000 / 0.000 | 0.001 / 0.001 | — |
| 12 post fields | 1 / 1 | 1.527 / 1.553 | 2.533 / 3.822 | +1.7% |
| 24 translated options | 48 / 4 | 10.489 / 4.412 | 19.632 / 6.464 | −57.9% |
| 24 missing translations | 96 / 8 | 17.917 / 6.537 | 23.917 / 9.940 | −63.5% |
| 48 options and 10 repeater rows | 236 / 41 | 52.038 / 27.633 | 62.573 / 54.869 | −46.9% |
| 24 translated options read five times | 48 / 4 | 14.350 / 8.524 | 21.669 / 12.253 | −40.6% |

All 60 measured requests in each scenario had the same SQL count for a given
revision. Ordinary post fields still used one query. Their median time changed
by 0.026 ms.

| Full HTML response | HTTP p50 | HTTP p95 |
| --- | ---: | ---: |
| Control | 114.117 / 110.277 | 165.162 / 168.382 |
| 12 post fields | 111.878 / 118.089 | 160.190 / 185.768 |
| 24 translated options | 122.547 / 119.731 | 182.035 / 161.450 |
| 24 missing translations | 123.356 / 122.972 | 165.657 / 184.917 |
| 48 options and 10 repeater rows | 164.383 / 142.122 | 206.443 / 243.772 |
| 24 translated options read five times | 119.772 / 121.125 | 175.153 / 161.388 |

The ACF gains did not translate uniformly to full-page responses. For example,
the mixed page's median improved by 22.26 ms, but its p95 rose by 37.33 ms.
The disabled-plugin control for that page also saw p95 rise from 222.50 to
247.42 ms. A sequential comparison alone cannot isolate the cause of the
change in tail latency.

## Direct paired check

To reduce time-of-run effects, a third run alternated the two active plugin
revisions on consecutive requests. For this check only, the test fixture's
request-scoped plugin filter substituted a copy of `0afad32` for `4c196b1`
in the control arm. Both arms checked the plugin directory, presence of the
batching class, locale, localized ID, returned content and related post IDs.
The six workloads, order reversal, warm-ups and sample counts stayed the same.

Deltas are the median of 60 paired differences, optimized minus previous, in
milliseconds. Negative values mean the optimized revision was faster. Counts
show how many full HTML responses were faster on the optimized revision.

| Reads per request | ACF delta | HTTP delta | Faster HTTP responses |
| --- | ---: | ---: | ---: |
| Control | +0.000 | +0.498 | 27/60 |
| 12 post fields | -0.019 | -2.232 | 33/60 |
| 24 translated options | -6.254 | -1.060 | 32/60 |
| 24 missing translations | -11.467 | -11.503 | 45/60 |
| 48 options and 10 repeater rows | -23.004 | -22.534 | 51/60 |
| 24 translated options read five times | -5.413 | -11.470 | 43/60 |

[Paired summaries](paired-batching.jsonl) include the median and p95 of each arm and the paired differences.

The most consistent full-page gain was on the mixed page, with a median
saving of 22.53 ms per pair. Its HTTP p95 still increased from 216.10 to
224.49 ms. With only translated options, 32 of 60 responses were faster,
so the reduction in SQL calls alone does not establish a page speed gain
for this workload.

## How batching works

On WordPress 6.4 and later, the first field keeps the usual ACF read path.
A second distinct field under the same parent triggers cache priming for its
batch of up to 64 fields (128 option names, including hidden references).
The first two references can already have been fetched by ACF at this point.
Further batches are read only as needed. Local field definitions and field
groups saved in WordPress both work. Repeater subfields are primed in batches
before ACF expands the stored row count.

The plugin tracks batches separately for each site, storage ID and parent.
The localized and shared IDs therefore warm independently. If all translations
exist, no shared group is prefetched. When ACF reads a shared value the same
mechanism applies to the unsuffixed group. WordPress owns cache hits, misses
and invalidation. The plugin never supplies a replacement value from the new
hooks. This preserves normal ACF formatting, filters and language handling.
Admin requests and WordPress versions without `wp_prime_option_caches()` keep
the existing read path.

## Scope and limits

PHP 8.6.1, WordPress 7.2, ACF Pro 6.8.13.1, Polylang 3.9.3, WPGraphQL 2.32.0,
Apache and MariaDB 11.4.14. The fixture had 100 pages, 42,600 non-autoloaded
option rows, 2,500 posts and 60,000 ACF post metadata rows including references.
The same page rotation, language, content and relationship checks ran for each
revision. The fixture, seeding script and timer were unchanged.

Priming can fetch unused siblings when a template reads only a few fields in
a large group. The gains depend on query latency, payload size and cache
configuration. This test used sequential loopback requests, a warm database
and no persistent object cache. It does not measure concurrent throughput,
write latency or production performance.

## Correctness checks

The full local matrix passed on WordPress 7.1.5 and 7.2, each with PHP 8.4.29,
8.5.14 and 8.6.1. Each combination ran 64 unit tests and 17 functional tests
(234 PHPUnit assertions overall), followed by four Chromium scenarios.
PHP 8.4 and 8.5 used the PHP development server for browser tests. PHP 8.6
and all performance measurements used Apache.

Six of the seven new cache tests failed on the previous revision, including
the query budgets for fallback and repeater reads. The exclusion test passed
on both. All seven passed with batching enabled.
