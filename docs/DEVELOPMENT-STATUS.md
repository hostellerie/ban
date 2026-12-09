# Ban 2.1 development status

Initial implementation batch; not a release candidate. The install version remains 2.0.5 until the 2.1 migration and staggered-upgrade path are validated. Minimum target: Geeklog 2.2.2 and PHP 5.6.40.

- Portable IPv4/IPv6 CIDR and range helpers, rule validation and bounded regex matching.
- Plugin-owned locale resources with fallback and runtime message substitution.
- Administrative POST/token handling and context-aware output encoding.
- Standalone synthetic regression tests and PHP matrix CI.

Full Geeklog integration, database migrations, legacy integration transition, expiry/allowlist/cache consistency, native configuration, scheduled maintenance and autonomous detection remain to be implemented or validated. No runtime or release approval is implied. See [ROADMAP.md](../ROADMAP.md).
