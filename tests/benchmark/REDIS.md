# Option preloading with Redis after F5

Keep preloading enabled for the multi-field pages tested here. Even with
warm Redis and zero SQL queries in both variants, the mixed page went from
239 to 92 Redis commands. Median ACF read time fell from 22.72 to 13.70 ms
and the additional PHP heap peak grew by 17.9 KiB. Preloading was faster
in 54 of 60 warm pairs for this workload.

This run used Redis 7.4.12 with Redis Object Cache 2.5.4 and Predis 2.1.2.
Each cell shows **without / with preloading**. Times are milliseconds.
SQL and Redis counts cover only the field reads and were constant within
each variant across all 60 measured pairs.

## Cold Redis

| Workload | SQL | Redis commands | ACF p50 | ACF p95 | PHP CPU p50 | Peak KiB p50 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Control | 0 / 0 | 0 / 0 | 0.00 / 0.00 | 0.00 / 0.00 | 0.01 / 0.01 | 0.0 / 0.0 |
| 12 post fields | 1 / 1 | 3 / 3 | 1.00 / 0.99 | 1.21 / 1.27 | 0.75 / 0.76 | 58.8 / 59.2 |
| 24 translated | 49 / 5 | 98 / 55 | 13.86 / 4.18 | 18.29 / 4.94 | 7.41 / 2.96 | 91.0 / 132.6 |
| 24 missing | 73 / 8 | 146 / 156 | 19.52 / 6.20 | 21.72 / 7.38 | 10.20 / 4.22 | 95.9 / 196.0 |
| 48 options and 10 rows | 223 / 52 | 586 / 440 | 69.99 / 35.19 | 84.30 / 92.95 | 36.17 / 20.71 | 362.0 / 386.7 |
| 24 translated, five passes | 49 / 5 | 98 / 55 | 16.55 / 7.29 | 28.04 / 10.51 | 10.35 / 6.10 | 91.0 / 132.6 |

When translations were missing, the plugin read both localized and shared
keys. Redis commands increased from 146 to 156, but SQL fell from 73 to 8.
This was also the largest memory cost at about 100 KiB extra. On the mixed
page the median improved while the ACF p95 increased from 84.30 to 92.95 ms.

## Warm Redis

| Workload | SQL | Redis commands | ACF p50 | ACF p95 | PHP CPU p50 | Peak KiB p50 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Control | 0 / 0 | 0 / 0 | 0.00 / 0.00 | 0.00 / 0.00 | 0.01 / 0.01 | 0.0 / 0.0 |
| 12 post fields | 0 / 0 | 1 / 1 | 0.62 / 0.64 | 0.87 / 0.77 | 0.59 / 0.61 | 47.6 / 48.0 |
| 24 translated | 0 / 0 | 49 / 5 | 5.17 / 2.53 | 5.63 / 2.95 | 3.75 / 2.31 | 90.7 / 94.7 |
| 24 missing | 0 / 0 | 49 / 6 | 5.99 / 3.10 | 6.99 / 3.35 | 4.46 / 2.79 | 93.0 / 130.0 |
| 48 options and 10 rows | 0 / 0 | 239 / 92 | 22.72 / 13.70 | 27.26 / 15.67 | 15.54 / 10.65 | 339.0 / 356.9 |
| 24 translated, five passes | 0 / 0 | 49 / 5 | 8.46 / 5.64 | 9.59 / 7.47 | 6.96 / 5.41 | 90.7 / 94.7 |

Warm means a repeated request. It does not imply every key exists.
For example, the English group has 24 missing fields and 24 missing hidden
references. Batched reads can check all 48 absent keys in addition to the
keys the template needs. For the translated workload, the preloader recorded
49 key hits and 48 misses in five commands, compared with 49 hits and zero
misses in 49 commands without preloading. Both paths avoided SQL.

The result supports keeping the existing lazy trigger. The benchmark does
not measure reading just two fields from a very large group, where the
cost of fetching unused siblings may outweigh the benefit.

## Protocol

Run `npm run benchmark:redis -- 60` after [starting wp-env](../../TESTING.md#performance-benchmark).
The [JSONL report](redis-cache.jsonl) contains the environment, p50, p95 and
paired differences (on minus off). The same six workloads and saved English
choices as the [F5 benchmark](F5.md) run on WordPress 7.2, PHP 8.6.1 without
Xdebug, ACF Pro 6.8.13.1 and Polylang 3.9.3. The test site used port 9189.

- Both variants keep localization active. The baseline removes only the two
  preloading hooks. The first variant alternates between iterations.
- Each variant starts with a new random Redis key prefix. Its first HTTP
  request is cold. The second immediately repeats the same page and prefix
  with a fresh PHP request and warm Redis. A short-lived marker verifies
  that the first request can add a key and the second sees that key.
- Five iterations per workload warm up the environment. The remaining 60
  iterations each produce four requests per workload, or 1,440 measured
  requests in all. Only Redis starts cold. MariaDB and PHP stay running.
- The runner checks language, storage ID, scalar values, row labels and
  related post IDs and rejects lost connections and key evictions.
- Two Redis INFO snapshots bracket the ACF reads outside the timer. The
  command delta excludes the first INFO. Key hits and misses count individual
  keys, so a single multi-key command can contribute several hits or misses.
  Command counts include writes and do not measure network round trips.

The Redis server shares the test site's network namespace and listens on
loopback. There is no separate network hop to another host. PHP CPU and
heap figures exclude Redis and MariaDB. Neither a remote Redis service nor
PhpRedis was measured. Compare the variants within this run. Separate
benchmark sessions have different timing noise.
