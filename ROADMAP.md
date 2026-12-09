# Ban 2.1.0 roadmap

Status: feature freeze; corrective audit and runtime validation in progress. Development branch: `develop-2.1`.

## Vision and baseline

Ban is an autonomous application-level protection plugin for Geeklog. It must work without Monitor, GUS or Hello. Monitor owns historical analytics, incident correlation and recommendations; Ban owns enforcement and lightweight real-time detection. Apache/WAF remain responsible for filtering before PHP. Never modify shared server configuration automatically.

Preserve the Ban 2.0.5 baseline: exact and regex rules, IPv4 ranges/CIDR, allowlists, permanent and temporary bans, login and error-limit hooks, local Stop Forum Spam data, logging, email and plugin API. Verify existing behavior before refactoring.

## Governing references and Phase 0 — readiness (P0)

- Follow the public [runtime policy](https://github.com/hostellerie/memorandum/blob/main/docs/policy/geeklog-runtime-support-policy.md) and [development guide](https://github.com/hostellerie/memorandum/blob/main/docs/development/plugin-development-guide.md). Verify APIs against [Core 2.2.2 source](https://github.com/Geeklog-Core/geeklog/tree/v2.2.2) and official documentation. Proposed contracts are not implemented Core guarantees.
- [ ] Coordinate security and compatibility audits across Ban, GUS and Monitor. Stabilize independent Ban protection before GUS schema changes and subsequent Monitor integration. Confirmed urgent security fixes follow targeted maintenance and coordinated disclosure.
- [ ] Inventory callbacks, permissions, configuration, schema, storage, dependencies, PHP syntax and current behavior against Ban 2.0.5; establish reproducible baseline tests and performance measurements.
- [ ] Define one canonical enforcement path, event deduplication and failure behavior; verify native hook ordering and distinguish generic Core error counts from classified evidence. Avoid special-case patches and mandatory providers.

## Phase 1 — Security hardening (P0)

- [ ] Audit database operations; use safe Geeklog database APIs and context-appropriate escaping.
- [ ] Validate and normalize client IPs and request metadata; use REMOTE_ADDR by default, with explicitly configured trusted proxies only.
- [ ] Validate regular expressions, bound input and matching cost, and handle invalid patterns safely.
- [ ] Enforce consistent allowlist precedence across exact, range and regex rules; never authenticate crawlers solely by User-Agent.
- [ ] Audit administrative permissions, POST/CSRF protection, output escaping and log injection; document emergency administrative recovery.
- [ ] Preserve manual bans and existing data during upgrades; test concurrent inserts and duplicate rules.

## Phase 2 — Modernization (P1)

- [ ] Support normalized IPv4 and IPv6 exact matches, ranges and CIDR.
- [ ] Integrate site-specific native Geeklog configuration; migrate legacy settings without silently changing active policies.
- [ ] Return explicit HTTP 403 for denied access and 429 with appropriate Retry-After for rate limiting; avoid blank success pages and redirect loops.
- [ ] Verify decision-cache invalidation on rule creation, modification, deletion and expiry; bind decisions to relevant IP and request context.
- [ ] Target Geeklog 2.2.2 minimum and 2.2.3; PHP 5.6.40 minimum syntax/runtime plus relevant PHP 8.x (including 8.1/8.3 regression targets and maintained versions). Align autoinstall metadata, compatibility callbacks, plugin.json, CI, README and release notes. Validate MySQL/MariaDB/PostgreSQL before declaring support. Preserve historical persisted data without older Core runtime shims.
- [ ] Make plugin-specific messages independent of Core numbered arrays and other plugins' translations; declare required globals explicitly, use local English fallback, substitute runtime values at rendering, and test each locale from function scope with and without Core translations (identical plugin messages, Core arrays unchanged).
- [ ] Reconcile README/configuration defaults and document actual protection behavior.
- [ ] Keep unconditional bootstrap free of request-specific work, external calls and queries requiring pending migrations; use public Core APIs, lifecycle callbacks and feature detection. One canonical definition per callback.
- [ ] Follow the [native configuration guide](https://github.com/hostellerie/memorandum/blob/main/docs/reference/plugin-configuration-migration-guide-2.2.2.md): explicit migration, valid subgroup/tab/fieldset, local labels/tooltips, documented mapping of legacy keys; do not silently overwrite Core speed-limit settings.

## Phase 3 — Autonomous behavioral detection (P1)

- [ ] Reuse native login/error/speed-limit events where available; establish a lightweight bounded fallback or report unavailable capabilities.
- [ ] Maintain only the site-scoped, bounded atomic counters needed for autonomous security decisions (classified events, distinct suspicious paths and bursts). Do not recreate audience analytics.
- [ ] Distinguish high-confidence suspicious requests from ordinary 404s.
- [ ] Exclude ordinary missing editorial images, favicons, Apple touch icons and standard resource discovery from automatic security penalties; retain genuine errors and evidence. Validate classification across all enforcement paths; document legacy policy transitions and require review rather than silently broadening enforcement.
- [ ] Treat changing User-Agent, referrers and raw request volume as secondary signals, not proof of malicious behavior.
- [ ] Use the optional GUS `traffic.activity.summary` capability through the existing native service API (`PLG_invokeService`, proposed service `traffic_activity_summary`, schema 1). Reuse already-collected, compatible aggregates only when coverage, identity, time window, freshness and cost are suitable. Missing, stale, excluded, privacy-limited or unsupported data is unknown, not zero. Never override privacy settings or combine overlapping counts; select one source per metric/window. Ban-owned security counters remain authoritative for classified security events. Report the legacy coverage transition explicitly.
- [ ] Do not parse full logs, run expensive analytics or perform remote lookups per request. Events blocked before PHP may not reach Ban; document this coverage limitation.

## Phase 4 — Protection policy (P1)

- [ ] Provide observation, administrator-assisted and explicitly opted-in automatic modes; new behavioral rules default to observation.
- [ ] Configurable thresholds and reason codes, temporary sanctions, expiry checks at enforcement time, progressive recurrence policy and manual review for permanent bans; never impose automatic permanent sanctions.
- [ ] Validate experimental thresholds and progressive temporary sanctions with synthetic traffic fixtures before enabling enforcement; do not hard-code universal thresholds.
- [ ] Respect existing manual policy, verified allowlists and shared IP/NAT considerations; provide review, reset, unban and audit history.
- [ ] Bound alert frequency and storage; record evidence and decisions without storing credentials or sensitive query values.

## Phase 5 — Performance and multisite (P1)

- [ ] Isolate policy, counters, bans, cache and logs by active site/database/configuration, even with shared plugin files and document root.
- [ ] Use indexed bounded queries, atomic increments and scheduled cleanup; measure latency, query counts and storage growth with representative synthetic traffic.
- [ ] Move Stop Forum Spam updates to Geeklog scheduled tasks; use TLS verification, timeouts, bounded downloads, archive validation, locking and atomic replacement with last-known-good fallback.
- [ ] Keep mutable data outside replaceable plugin files, public root and cache-clear targets; derive private storage from active site's path_data per [storage guide](https://github.com/hostellerie/memorandum/blob/main/docs/operations/plugin-persistent-storage-guide.md); optional shared external list only with explicit configuration and concurrency safeguards.
- [ ] Follow [shared-files upgrade safety](https://github.com/hostellerie/memorandum/blob/main/docs/operations/plugin-shared-files-upgrade-safety.md): detect persisted version per site, retain safe legacy enforcement before upgrade, use explicit restartable migrations, verify new state before version marker and retain old data for recovery; no frontend schema migration.
- [ ] Keep DNS/network/email work off the hot request path; preserve manual protection when integrations are unavailable.

## Phase 6 — Optional interoperability (P2)

- [ ] Preserve existing Ban API compatibility; document permissions, site scope, validation and idempotency.
- [ ] Follow the proposed public [capability contract](https://github.com/hostellerie/memorandum/blob/main/docs/contracts/plugin-capability-contract.md); verify actual APIs, feature-detect optional providers and expose bounded permission-checked read-only status and aggregates. No parallel registry.
- [ ] Allow Monitor to recommend bans; Ban remains the sole owner of enforcement and evaluates its own policy. No automatic cross-site sanctions or trusted-caller bypass.
- [ ] Optional Hello notifications and GUS data integration; no mandatory dependency. Use the existing provider-owned capability convention and native service calls; no new registry, broker, queue, generic adapter framework, REST endpoint or shared storage. Start with one read-only GUS aggregate service; use existing Monitor summaries for review-only diagnostics, not synchronous enforcement. Check availability on enabled providers and validate the versioned result; never trust a provider name as authorization. No per-request external analytics, no duplicate event collection for optional enrichment. Add further interfaces only for a measured unmet need.
- [ ] Coordinate structured security events with future Core improvements without requiring Geeklog 2.2.4 for baseline protection.
- [ ] Coordinate with Monitor 1.6.0; do not duplicate historical analytics.

## Release gates

- [ ] Test cache invalidation across requests and sites, database/storage/provider failure, exhausted counter capacity and missing schema; maintain manual protection where possible and report degraded behavioral coverage without site-wide lockout.
- [ ] Verify no synchronous DNS, remote list download or email on the public hot path; bounded cron work, alert deduplication and retention.
- [ ] Fresh installation, upgrade from 2.0.5, enable/disable/uninstall, frontend and administration rendering, migration interruption/retry and documented rollback with preserved rules. Verify native lifecycle and independent locale/bootstrap tests.
- [ ] Runtime tests with Ban alone, then each optional integration: absent/disabled provider, incompatible schema, denied access, stale or incomplete data, non-overlapping versus overlapping coverage, load order, and site isolation. Verify that optional enrichment never weakens mandatory local protection or adds unacceptable query/latency cost.
- [ ] Two sites sharing plugin files with independent databases; upgrade one site while the other retains old persisted state.
- [ ] Test allowlist precedence, IPv4/IPv6, expired bans, rule changes during a session, concurrent counters, legitimate crawlers, shared IPs, missing headers, ordinary 404s and suspicious bursts.
- [ ] Use synthetic public regression fixtures. Before publication, verify destination visibility and review all files, links, examples, reports, commit messages and archives for confidentiality. Exclude private repository references, production identifiers, operational details, raw logs, secrets, personal information and undisclosed security findings.
- [ ] Validate PHP 5.6.40 and PHP 8.x lint/runtime, database matrix, performance (baseline vs candidate p95 latency, SQL counts, storage and concurrency), security regression tests and actual installable archive. Verify source headers and PHPDoc for every named function, consistent authorship/license/version metadata, native admin navigation, configuration help and ACL/CSRF. Document migration, recovery, limitations and measured results with commit SHA; no compliance claims before tests.
- [ ] Prepare upstream PR and release notes only after validation.

Implementation evidence is recorded in docs/DEVELOPMENT-STATUS.md. Unchecked release gates remain open; no release approval is implied.
