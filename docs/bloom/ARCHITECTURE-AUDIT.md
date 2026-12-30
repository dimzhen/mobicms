# Phase 00B — Architecture audit

Status: partial; runtime and complete source inventory pending.

## Verified architecture
www/index.php loads Composer, config/container.php, HttpSoft Application, config/pipeline.php and config/routes.php. Apache vhosts confirm /app/www/www as document root. www/.htaccess rewrites non-files and non-directories. BLM-007 resolved.
Container registers configuration, PDO factory, logger, render engine, session, cookie manager, response factory, middleware resolver and routing. Pipeline runs error handler, IP/user agent, content length, body parser, route match, cookie send, session and dispatch. Only registered route is GET / to DemoApp HomePageHandler. Handler depends on PDO and queries test table; GET session/reset mutate session state. This is a demo, not a production CMS.

## Locked core references
container f070cc85f39e2bd61d1ecb553a8fe53cd59b4440; contract b2068bd2bea09af5a75683e7f6e30c5383d54078; render 917acbe9f4f386daaea396498c06fb4ad3796c3f; system dd271620e6e47ac434c2f5ad99b44829d2f109e5. All dev-main. Root and system require ~8.4; this constraint allows later 8.x minors but does not establish runtime compatibility. Keep lockfile unchanged until tested.

## Additional findings
- BLM-008: relative chdir in www/index.php; anchor to __DIR__ and handle failure.
- BLM-009: Apache Options Indexes enabled in both vhosts; disable listing.
- BLM-010: demo-only routing and test table dependency; replace demo with minimal application after smoke baseline.
- BLM-011: Psalm scopes system/src and config, not www; evaluate extending coverage.
- BLM-012: no explicit authentication or CSRF middleware in global pipeline; review locked packages and handlers before conclusions.
- BLM-013: config/config.php defaults debug true and cookie_secure false; local development only, require safe deployment settings.
- BLM-014: config.local.php loaded but not excluded by observed .gitignore; protect local secrets before deployment.
- BLM-015: demo GET session/reset mutate state and render diagnostic data; remove or isolate demo before public use; template escaping not verified.

## Next actions
Apply small isolated bootstrap and development web-server hardening patches, add locked dependency install and smoke CI, then review actual schema and locked package implementations. No full source inventory, database migration, runtime, security or CI pass claimed. Do not mark Gate 00 complete until remaining evidence is obtained. All changes restricted to bloom.
