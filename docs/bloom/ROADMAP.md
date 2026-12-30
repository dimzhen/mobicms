# Bloom development roadmap

Bloom is an independent development branch of mobiCMS, based on ID at f43e995. Preserve upstream attribution and GPL-3.0-only licensing. Do not modify ID or upstream main.

## Product direction
Community-first, mobile-first, lightweight, modular, self-hosted CMS. Shared hosting and Android KSWeb are target environments; Docker remains optional. Critical functions must work without external services.

## Delivery gates
- [ ] 00: Inventory application and dependency source, routes, schema, security boundaries, tests, licensing and upstream differences.
- [ ] 01: Stabilize core, pin reproducible dependencies, assess PHP 8.3–8.5 compatibility, establish CI and security tests.
- [ ] 02: Web installer, migrations, rollback, shared hosting and KSWeb validation.
- [ ] 03: Administration, RBAC, audit logs, backup and upgrade manager.
- [ ] 04: Community: profiles, forums, messaging, notifications, moderation.
- [ ] 05: Content, media, taxonomy, SEO and recovery.
- [ ] 06: Themes, modules, extension contracts.
- [ ] 07: Mobile performance, accessibility, optional PWA.
- [ ] 08: Release hardening, regression tests and documentation.

## Initial verified baseline
README declares early development and local testing only. composer.json requires PHP ~8.4, ext-mbstring, ext-pdo, mobicms/contract and mobicms/system at dev-main, PSR container ^2.0. Existing checks invoke PHP CS Fixer and Psalm. These are configuration observations, not runtime verification.

## Engineering policy
Audit existing implementations before adding replacements. Preserve upstream compatibility where practical. Do not claim a gate passes without evidence. Never expose configuration, credentials, backups or executable uploads. Keep deployment reproducible; evaluate dependency locking and supported versions before changing constraints. Test installation and upgrades separately. No production readiness claim until release gate passes.
