# Native configuration (development)

> **Important — before upgrading from Ban 2.0.5:** Back up your existing Ban config.php outside the plugin directory and public document root. Geeklog replaces plugin files during upgrades. Customized file-based settings are not imported automatically.

Ban 2.1 introduces five native configuration tabs. Existing database rules are retained; the version marker changes only after configuration rows and permissions have been verified.

## Upgrade procedure

1. Back up the database, private data and original Ban config.php before replacing any files. For shared-files installations, retain the effective settings for every site.
2. Upgrade using Geeklog's plugin administration. Missing native configuration rows are initialized with defaults; existing native rows are not overwritten. No import file is required.
3. Immediately review Ban's native configuration interface and manually restore the applicable customized settings from the saved copy. Until reviewed, the effective policy may differ from your previous settings. Keep the site under maintenance during the transition.
4. Review the old ttl_meduium setting under its new ttl_medium name, the Core security thresholds, SFS settings and retired GUS options. Automatic permanent sanctions are no longer supported. Keep the original backup until verification is complete.

Already marked 2.1.0 development installations can invoke the explicit plugin upgrade callback in an authorized maintenance context to initialize missing rows without overwriting existing values. The standard UI may not offer an upgrade when versions match; do not edit version markers to force it. Fresh test installation is an alternative. No frontend migration. Real lifecycle and concurrent upgrade testing remain required.

The new configuration UI uses English labels as a fallback. Legacy GUS settings are retained but inactive; Ban no longer accesses GUS tables. The local experimental replacement is implemented, not runtime-certified.

Experimental local behavior: enable `behavior_enabled` to replace immediate Core error-limit sanctions with observation of classified events. `behavior_enforce` defaults to false and must be enabled separately for temporary enforcement. The initial experimental threshold is three Core events of the same type per ten-minute fixed window; these are not raw request counts. Missing site secret, storage failure, contention or capacity exhaustion skips experimental enforcement. Ordinary 404s are excluded. Existing invalid-login policy is unchanged. This initial implementation needs actual Geeklog callback, private-storage and concurrency validation before release. 

SFS updates: scheduled updates are now available if explicitly enabled; the existing protected admin action also uses the same bounded downloader. The official HTTPS source is fixed; custom legacy archive names/locations are not used. The private site-scoped list supersedes the read-only legacy list on first successful update. Failed downloads preserve the active list. A minimum eight-hour retry interval applies even after failure. Actual download and lookup performance are pending integration tests.

New SFS updates publish a sorted binary index as the single active generation. Existing CSV lists remain readable until a successful indexed update. Index construction uses sorted batches of at most 50,000 records and a bounded external merge, accepting up to four million addresses within the existing 64 MiB input limit. Failed builds preserve the active index. Verify upstream format, available disk space and host resource limits during integration. The active index is searched by binary search, not by loading the list into memory.
