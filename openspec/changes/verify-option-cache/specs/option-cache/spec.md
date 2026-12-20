## ADDED Requirements

### Requirement: Lazy preloading
On the front end with WordPress option priming available, the plugin SHALL wait for a second distinct field before preloading siblings from the same registered option group. Only the requested batch of up to 64 field names may be primed, including its ACF references.

#### Scenario: Reading a translated group
- **WHEN** a template reads one translated field twice and then another field in the same group
- **THEN** the first two reads leave siblings cold and the next read warms the localized siblings and references without reading their shared values.

#### Scenario: Group stored in the database
- **WHEN** two different fields in a database-defined group are read
- **THEN** the other field in the same batch is available in the WordPress cache.

#### Scenario: A group spans two batches
- **WHEN** a template touches only the first two fields of a 68-field group
- **THEN** the last four fields remain cold until a field in that batch is read.

#### Scenario: Excluded or administrative reads
- **WHEN** two fields are read on an excluded page or in wp-admin
- **THEN** the plugin leaves unread sibling values and references cold.

### Requirement: Storage isolation and freshness
Preloading SHALL preserve ACF values across sites, languages and inheritance choices. WordPress owns cache invalidation for option writes and deletes.

#### Scenario: Language switch
- **WHEN** the same group is requested using English and French slug suffixes
- **THEN** each language primes its own siblings and returns its own values.

#### Scenario: Switching sites
- **WHEN** the same group and storage ID are read on two sites with separate ACF read contexts
- **THEN** each site primes its own batch and restoring the original site returns its original value.

#### Scenario: Missing translation followed by writes
- **WHEN** an inherited value is read, translated and then deleted
- **THEN** the reads return the shared, localized and shared values in order, and disabling fallback suppresses the shared value.

#### Scenario: Intentional empty translation
- **WHEN** English keeps a customized empty field and French inherits it while the shared value changes
- **THEN** a fresh ACF read with warm WordPress caches keeps English empty and shows the edit in French
- **AND** clearing the English choice exposes the edited value
- **AND** the initial cold read of three fields per language loads the F5 choice map only once per language.

### Requirement: Repeater rows
The plugin SHALL preload direct row values and references in bounded batches before ACF expands the rows, preserving row order and values.

#### Scenario: Shared repeater
- **WHEN** the localized repeater is absent and five shared rows exist
- **THEN** ACF returns the shared rows in order within five page-key queries.

#### Scenario: Nested localized rows
- **WHEN** a localized section contains an empty caption at the same position as a nonempty shared caption
- **THEN** the empty caption stays empty, each nested reference uses its full localized row path and the shared caption stays cold.

#### Scenario: Full batch and remainder
- **WHEN** a localized repeater contains 33 rows with two subfields each
- **THEN** two row queries cover 64 subfields and the remaining two, including references, and all 33 rows match the stored data.

### Requirement: Equivalent reads
With localization enabled, the preloader SHALL preserve the expected scalar values and related post IDs while reducing SQL reads for multi-field option pages on a cold cache.

#### Scenario: Paired F5 requests
- **WHEN** otherwise identical English requests start with a cold cache and run with and without the two preloading hooks and a saved custom choice
- **THEN** both requests resolve the same localized page, expected text and relationships
- **AND** the translated, missing, mixed and repeated field workloads execute fewer SQL queries with preloading.

### Requirement: Resource measurements
The benchmark SHALL report the cost of the same field reads in both arms of each pair, independently of WordPress startup.

#### Scenario: CPU and PHP memory
- **WHEN** a benchmark finishes with Xdebug disabled
- **THEN** each workload reports p50 and p95 for SQL count, elapsed time, PHP worker user and system CPU time, total CPU time, additional peak heap usage and net heap change
- **AND** the report includes paired differences and identifies the PHP version and Xdebug state.

#### Scenario: Cold and warm Redis
- **WHEN** the Redis benchmark compares preloading on and off
- **THEN** each variant starts in a fresh key namespace and repeats the same page in a second HTTP request using that namespace
- **AND** a probe verifies the cold and warm states, and a disconnected or evicting cache fails the run
- **AND** the runner checks values and related IDs across both states and reports SQL, Redis commands, key hits and misses separately for each state.
