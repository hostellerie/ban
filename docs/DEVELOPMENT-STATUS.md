# Ban 2.1 development status

Initial implementation batch; not a release candidate. The development code version is 2.1.0; migration and staggered-upgrade validation remain pending. Minimum target: Geeklog 2.2.2 and PHP 5.6.40.

- Portable IPv4/IPv6 CIDR and range helpers, rule validation and bounded regex matching.
- Plugin-owned locale resources with fallback and runtime message substitution.
- Administrative POST/token handling and context-aware output encoding.
- Standalone synthetic regression tests and PHP matrix CI.

Second batch: deterministic local rule precedence, expiry at evaluation, retirement of legacy session decision cache, normalized exact IPv6 matching, HTTP 403 denial, scheduled expiry cleanup and synthetic decision tests. Generic 404 counts no longer trigger automatic sanctions. Automatic SFS downloads from request bootstrap are paused until a safe scheduled replacement is available. The legacy custom redirect is superseded by a plain 403 response. Re-evaluating rules on every request is a correctness-first approach; benchmark query cost and add a revision-aware cache only if justified.

Full Geeklog integration, database migrations, legacy GUS integration transition, native configuration, secure SFS maintenance, autonomous detection and performance testing remain to be implemented or validated. No runtime or release approval is implied. See [ROADMAP.md](../ROADMAP.md).

Third batch: native configuration schema, five tabs, explicit 2.0.5 migration, per-site legacy input, configuration merge checks and permission registration. Integration validation pending. See [CONFIGURATION.md](CONFIGURATION.md).

Fourth batch: remove GUS storage dependency from request evaluation and host metadata; preserve legacy settings and display a coverage warning. The autonomous replacement is pending; do not treat this transition as equivalent behavioral protection. Static independence regression guard added.

Fifth batch: bounded local observation of classified Core events, fixed ten-minute experimental window, threshold crossing, request deduplication, site-keyed identifiers, nonblocking locking and scheduled expiry. Experimental mode is explicitly enabled; observation is the default within that mode, with a separate enforcement opt-in. Existing Core-event policy remains when experimental mode is disabled. Runtime integration and performance validation pending. No new analytics table or GUS dependency.

Sixth batch: HTTPS-only official SFS archive download with verified TLS, byte/time limits, single-entry extraction, list validation, site-local locking, attempt throttling and atomic publication to private data. Scheduled updates restored; legacy list remains read-only until successful update. Synthetic list tests added. Real endpoint, archive format, Core scheduler, shared hosting storage and lookup cost require integration validation. Existing legacy manual download remains POST/token protected. No release approval.

Seventh batch: filter exact IPv4 candidates in SQL, retain equivalent IPv6 spellings, and replace new SFS full-list scans with a sorted fixed-width binary index generated during validated updates. Existing CSV lists retain their legacy lookup until refreshed. No session decision cache. Index generation is bounded to 500,000 input addresses; validate actual provider list size, memory budget and runtime performance before release. No measured end-to-end performance improvement claimed.

Eighth batch: provider-owned capability discovery, native read-only dashboard and IP-only enforcement-status services, permission checks, legacy API safety changes and synthetic service tests. No mandatory integration or write service. Actual Geeklog dispatcher, UI consumer and concurrent mutation validation remain pending. See [SERVICES.md](SERVICES.md).

Feature freeze: corrective audit only. Administration input validation, output encoding, checked writes, missing-record handling, native date handling, canonical automatic IP storage and legacy zero-TTL handling corrected. Automated sanctions require a nonzero duration. Runtime lifecycle, SFS capacity and concurrency, documentation and distribution gates remain open.

Corrective audit: replace executable migration input with complete site-scoped JSON snapshot validation; fail before configuration writes on missing or incompatible settings; preserve native rows on retry and permit explicit same-version development repair. Synthetic tests cover invalid/missing values, zero TTL, native precedence and site isolation. Actual native lifecycle and concurrent upgrade tests remain open.

Migration decision superseding the previous mandatory snapshot approach: use the native configuration defaults for missing rows and preserve existing native settings. Administrators must save their old config.php before upload/replacement and manually restore custom settings. Removed the JSON import code and tests; retained native merge validation, explicit same-version repair and upgrade verification. Prominent warnings in README, installation and configuration instructions. Real migration and documentation audit remain pending.

Corrective audit: bounded external merge of SFS records (50,000-record batches, four million input records, existing byte limit), versioned index header with legacy-reader compatibility, checked cURL initialization and private temporary files. Synthetic regression builds an index exceeding the former 500,000-record limit. Actual provider download, resource measurements and full lifecycle remain pending.
