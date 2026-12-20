## 1. Functional guarantees

All test names below refer to `tests/functional/OptionCacheTest.php`. Run
`npm run test:functional` for single-site cases and `npm run test:cache:multisite`
for the site switch.

- [x] 1.1 Check lazy group reads, database fields and deferred batches with `test_group_is_lazy_and_does_not_read_the_shared_values_for_translations`, `test_database_field_group_uses_sibling_names` and `test_large_group_defers_untouched_batches`.
- [x] 1.2 Verify exclusions with `test_excluded_page_does_not_prime_siblings` and `test_admin_does_not_prime_siblings`.
- [x] 1.3 Check storage boundaries with `test_slug_switches_use_separate_batches` and `test_batches_are_independent_after_switch_to_blog`.
- [x] 1.4 Verify writes, deletes and F5 choices with `test_fallback_batches_misses_and_observes_writes_and_deletes` and `test_custom_empty_and_shared_values_after_a_multilingual_edit`.
- [x] 1.5 Exercise shared, nested and multi-batch rows with `test_shared_repeater_batches_row_values_and_references`, `test_nested_repeaters_keep_local_row_paths` and `test_repeater_primes_a_full_batch_and_the_remainder`.

## 2. Measurement

- [x] 2.1 Compare the same localized requests with and without preloading using `npm run benchmark -- 60 cache`. Record SQL, ACF and HTTP results in `tests/benchmark/F5.md`.
- [x] 2.2 Upload one Clover report covering both single-site PHPUnit suites and run the multisite check separately.
- [x] 2.3 Measure PHP worker CPU time and incremental peak and net PHP heap usage around each read block.
- [x] 2.4 Compare cold and warm persistent cache reads with `npm run benchmark:redis -- 60` and report results in `tests/benchmark/REDIS.md`.
