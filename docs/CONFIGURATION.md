# Native configuration (development)

Ban 2.1 introduces five native configuration tabs. Fresh installations use the schema defaults. The supported upgrade source is 2.0.5. Existing rules are retained; the version marker changes only after configuration rows and permissions have been verified.

## Upgrade procedure

1. Back up the database, private data directory and original Ban config.php before replacing files.
2. Export the old settings array as JSON from a trusted local administrative/CLI environment before replacing the files. Use an object with integer schema 1, source_version "2.0.5", and a settings object containing the complete supported legacy settings. The list is defined by BAN_configSchema() in lib/BanConfig.php, excluding the new behavior_enabled and behavior_enforce parameters. Use ttl_meduium or ttl_medium for the former medium duration, not conflicting values. Retain the original file separately for unsupported legacy options.
3. Save the snapshot outside the document root, in the active site's private path_data directory with permissions 0600. The filename is ban-legacy- followed by the SHA-256 of site_url + "|" + database table prefix, followed by .json (see BAN_legacySnapshotPath). Each site requires its own snapshot even if plugin files are shared. Do not commit or expose snapshots.
4. Run the native plugin upgrade. Missing, incomplete, invalid or incompatible snapshots stop the upgrade before configuration changes. In particular, legacy automatic permanent sanctions must be explicitly reviewed and changed to temporary durations in the migration input; never silently substitute a policy. Retain the original backup unchanged.
5. Existing native rows take precedence on retries; only missing rows are added. Keep the snapshot until the migration and rollback checks are complete. Review retired GUS settings and Core thresholds separately.

Already marked 2.1.0 development installations can invoke the explicit plugin upgrade callback in an authorized maintenance context to initialize missing rows without overwriting existing values. The standard UI may not offer an upgrade when versions match; do not edit version markers to force it. Fresh test installation is an alternative. No frontend migration. Real lifecycle and concurrent upgrade testing remain required.

The new configuration UI uses English labels as a fallback. Legacy GUS settings are retained but inactive; Ban no longer accesses GUS tables. The local experimental replacement is implemented, not runtime-certified.

Experimental local behavior: enable `behavior_enabled` to replace immediate Core error-limit sanctions with observation of classified events. `behavior_enforce` defaults to false and must be enabled separately for temporary enforcement. The initial experimental threshold is three Core events of the same type per ten-minute fixed window; these are not raw request counts. Missing site secret, storage failure, contention or capacity exhaustion skips experimental enforcement. Ordinary 404s are excluded. Existing invalid-login policy is unchanged. This initial implementation needs actual Geeklog callback, private-storage and concurrency validation before release. 

SFS updates: scheduled updates are now available if explicitly enabled; the existing protected admin action also uses the same bounded downloader. The official HTTPS source is fixed; custom legacy archive names/locations are not used. The private site-scoped list supersedes the read-only legacy list on first successful update. Failed downloads preserve the active list. A minimum eight-hour retry interval applies even after failure. Actual download and lookup performance are pending integration tests.

New SFS updates publish a sorted binary index as the single active generation. Existing CSV lists remain readable until a successful indexed update. Index construction currently accepts at most 500,000 entries (including duplicates), with no replacement on failure. Verify upstream list size and host memory limits during integration. The active index is searched by binary search, not by loading the list into memory.
