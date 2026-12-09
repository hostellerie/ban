# Native configuration (development)

Ban 2.1 introduces five native configuration tabs. On a fresh install, settings are initialized from the plugin schema. The supported upgrade source is 2.0.5. Existing rules are retained; the version marker is written after configuration initialization and permissions.

Before replacing files, back up the database and the old config.php. For customized installations, prepare a site-local trusted PHP file named ban-legacy-config.php in Geeklog's private path_data directory returning an array of the former Ban settings (not the entire old script). This is an administrator-only migration input; never publish it. Each shared-files site must have its own backup. Existing native values take priority, and missing rows are initialized on retry. The legacy ttl_meduium key maps to ttl_medium. Core settings are no longer overridden; review Core thresholds separately. Old releases earlier than 2.0.5 must first upgrade to 2.0.5.

The new configuration UI currently uses English labels as a fallback. SFS automatic downloading remains paused; legacy GUS settings are transitional. Full installation, upgrade, permissions, persistence and shared-files tests remain required before release.

Legacy GUS settings are retained for migration only and no longer trigger enforcement. Ban no longer accesses GUS tables or requires its load order. Existing manual rules, local SFS checks and Core event hooks remain. Administrators are informed when former behavioral protection is unavailable. The autonomous replacement is not yet implemented.
