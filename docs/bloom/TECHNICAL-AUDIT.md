# Bloom Phase 00 — Technical audit

Status: partial; gate remains open.

## Verified evidence
- composer.json: PHP ~8.4, core dev-main dependencies, PSR-4, Psalm and CS Fixer.
- composer.lock exists; preserve locked installs. Review core references and update policy before changing constraints.
- docker-compose.yml: Apache/PHP, MariaDB, Mailpit, published database port 3306, development root password, Europe/Tbilisi timezone, utf8mb4.
- .github/workflows/analysis.yml: PHP 8.4, coding standard and static analysis jobs; no functional test job in this workflow.
- .gitignore excludes .env, vendor and runtime cache/log files.

## Findings
| ID | Finding | Priority | Action |
|---|---|---|---|
| BLM-001 | Core dependencies use dev-main | High | Review locked references and stable release availability |
| BLM-002 | Analysis workflow tests PHP 8.4 only | High | Validate supported versions before widening matrix |
| BLM-003 | Fixed development database root password | High | Parameterize local credentials; document production separation |
| BLM-004 | Database port published to host | High | Remove unnecessary exposure or bind loopback |
| BLM-005 | No functional test in analysis workflow | High | Inventory tests and add smoke coverage |
| BLM-006 | Docker timezone hardcoded | Low | Make configurable |
| BLM-007 | public/index.php lookup returned 404 | Investigate | Discover actual document root; do not assume missing entrypoint |

## Verification gaps
Local clone failed because github.com could not be resolved in execution environment. Connector reads succeeded for selected files. Full tree, routes, schema, authentication, dependency source, actual runtime and CI results remain unverified. No application changes or test-pass claims in this audit.

## Next gate
Complete source inventory, locate entrypoint and web root, review core package source and schema, then establish reproducible install and smoke test. Keep PHP constraints unchanged until tested. All changes remain on bloom.
