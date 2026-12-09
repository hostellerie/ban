# Ban 2.1 provider services (development)

Ban uses the existing Geeklog capability convention and native PLG_invokeService dispatcher. No new registry, external endpoint or provider dependency.

| Capability | Service | Schema | Access |
|---|---|---|---|
| dashboard.summary | dashboard_summary | 1 | ban.admin or Root |
| security.enforcement.status | security_enforcement_status | 1 | ban.admin or Root |

Both are read-only in-process services. External web-service invocations marked gl_svc are rejected. Capability discovery does not grant rights. The dashboard returns at most three active rule counts, status, alerts, links and observation time. Counts are rules, not distinct visitors. Database failure is unknown, not zero. The status service accepts an optional single validated IP and returns an IP-only rule decision (allow, deny, unmatched, unknown); it does not evaluate SFS or request metadata and is not a prediction of the full HTTP decision. No IP is echoed.

Legacy PHP compatibility: BAN_for_plugins_check_access, BAN_for_plugins_ban_found and BAN_insertREMOT_ADDR remain available with active-provider and administrator checks. BAN_for_plugins_ban_ip supports explicit temporary requests only; removal must use the protected rule editor (legacy false flag returns false). Existing callers must review this deliberate safety change. Temporary requests respect IP-only allow rules and reject duplicate/effective denies. Plugin names do not authenticate callers. No new write service is exposed. HTTP controllers are responsible for CSRF before calling legacy PHP functions. Internal automatic protection uses its own private implementation path; PHP plugins are trusted application code, not a sandbox.

GUS and Monitor remain optional. No new GUS service consumer until a compatible provider exists. Monitor recommendations remain review-only. Actual Geeklog dispatcher, permissions, concurrent writes and consumer integration must be tested before release.
