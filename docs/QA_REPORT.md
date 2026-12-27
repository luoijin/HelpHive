# QA report

The approved layout, fonts and theme were preserved. This pass includes the pre-existing working-tree changes and the corrections listed below. Database mutation checks used isolated databases with the `helphive_qa_` prefix. The configured application database was not migrated or seeded.

Line references identify the inspected code before corrections. Current functions are named so the checks remain usable after lines move.

| ID | Severity | Area | File and line | Evidence | Fix | Status |
|---|---|---|---|---|---|---|
| Q-01 | High | backend | app/models/HourModel.php:124,161 | Future attendance, future verification and cancelled verification returned true in the original reproduction. | All legacy attendance, verification and rejection writes require an active registration and a started event. The controls disable unavailable actions. Permanent state regression passes. | Fixed |
| Q-02 | High | backend | app/models/OpportunityModel.php:270 | Cancelling every registration removed certified hours from active-only totals. | Cancellation changes only registrations without verified hours and returns only affected volunteers for notifications. Mixed-event test passes 97 assertions, preserving all official totals and reports. | Fixed |
| Q-03 | High | backend | app/models/OpportunityModel.php:189 | Controller count and model write could observe different registrations. | The model locks the opportunity and current registrations before checking capacity and draft transitions. Independent-process race tests reject stale edits. | Fixed |
| Q-04 | Medium | backend | app/models/OrganizationModel.php:75 | Editing only website or other additional fields left rejection in place despite a success message. | An owner profile resubmission clears rejection in the existing transaction. Additional-details-only correction was verified against the scratch database. | Fixed |
| Q-05 | Medium | backend | app/controllers/AuthController.php:230 | Signup required location but omitted it from account creation. | Account creation persists the validated location. HTTP signup and private JSON export retain the supplied city. | Fixed |
| Q-06 | Medium | backend | app/utils/exporters/PdfExporter.php:24 | PDF route returned 500 because the dependency was absent. | Approved dependency and lockfile added with PHP 8.1 platform target and remote resources disabled. HTTP export returns 200. PDF text matches two verified CSV rows and excludes an unverified sentinel. Render inspected. | Fixed |
| Q-07 | Low | backend | app/models/RegistrationModel.php:37 | Same applicant retry on a full one-slot event returned `full`. | Existing active registration is checked before capacity rejection. Retry returns `duplicate`; a different applicant remains blocked. | Fixed |
| Q-08 | Low | git | README.md:323 | Contributor instructions referred to tooling and collaboration machinery. | Neutral contributor wording. Local instruction files remain on disk and are excluded locally. | Fixed |
| Q-09 | Medium | backend | app/views/opportunities/register.php:50 | Required phone, reasons, notes and agreements were not validated or stored. | Approved migration 009 adds private one-to-one details and versioned consent, written in the registration transaction and updated on re-registration. Existing-row migration, rollback, escaping, access and export-exclusion checks pass. | Fixed |
| Q-10 | Medium | frontend | app/views/opportunities/confirmed.php:4,26 | The activity name used the page title and the badge said pending despite immediate registration. | Uses the opportunity title and confirmed status, matching My Applications. | Fixed |
| Q-11 | Medium | frontend | public/assets/js/app.js:1041 | Client filtering hid server results matching only the short description. | The normalized searchable description includes the stored short description. | Fixed |
| Q-12 | Medium | frontend | app/models/SavedOpportunityModel.php:70 | Saved projection omitted image and activity metadata, causing false On-site and fallback images. | Selects the shared card's fields while retaining unavailable-entry redaction. | Fixed |
| Q-13 | Medium | frontend | app/views/volunteer/dashboard.php:13 | Organization users received a volunteer-only Saved link returning 403. | Organization accounts receive their allowed Applications link in the same card. | Fixed |
| Q-14 | Medium | frontend | app/views/layouts/modals.php:156 | City choices were not keyboard operable and expanded state stayed false. | Keyboard arrow, Enter and Escape behavior plus synchronized selection/expanded state. Browser keyboard selection verified. | Fixed |
| Q-15 | Low | frontend | app/views/layouts/modals.php:26,69 | Social buttons displayed integration-ready alerts and legal links used `#`. | Unavailable social controls are disabled with accurate explanations. Legal links use implemented routes. No authentication provider was added. | Fixed |
| Q-16 | Low | frontend | app/views/home/index.php:93; attendance and modal controls | Missing education image and unnamed repeated inputs. | Uses the existing local education asset and adds accessible control names. | Fixed |
| Q-17 | Medium | backend | app/controllers/AuthController.php:71,194,267 | Array email input returned HTTP 500. A backslash return path escaped intended local-path handling. | Validates scalar authentication fields and rejects backslash/control characters in return paths. HTTP validation responses replace 500; fallback is `/?modal=login`. Numeric hour input is also parsed without array coercion. | Fixed |
| Q-18 | Medium | backend | public/index.php:24 | PHP warning display depended on host settings outside local mode. | Explicitly disables displayed PHP errors outside local mode while retaining error logging. Verified by source inspection and lint. | Fixed |
| Q-19 | High | backend | app/controllers/RegistrationController.php:71 | The new validation-error view used unrestricted lookup, which could render a draft on invalid POST. | The registration POST loads only published opportunities. HTTP regression confirms private draft title is absent. | Fixed |

## Verification results

| Check | Result |
|---|---|
| PHP syntax and JavaScript syntax | Passed for application/config/public/test PHP files and both JavaScript files. |
| Route inventory | All 63 handlers resolve. Dynamic ID parameters match public method signatures. See QA_ACCESS.md. |
| Fresh database | Updated schema and seed load cleanly. Fresh column definitions match the upgraded QA database. |
| Additive migration | Tested on a seeded pre-009 database. Existing registrations and hours preserved exactly, with no fabricated historical consent. |
| Cancellation regression | 97 assertions passed. Exact affected recipients, repeated cancellation, ownership, rollback and official totals covered. |
| Concurrency and state regression | 97 assertions passed. Separate processes compete for the last slot, stale edits wait for a registration commit, and future/cancelled state writes are rejected. |
| Application details regression | Validation, one-to-one persistence, consent, private access, escaping, re-registration, failure rollback and cascade checks passed. |
| Private HTTP flow | Missing agreements return 422 with preserved input and field errors. CSRF failure returns 419. Submitter and owner can read details. Other users, public pages, notifications and exports cannot. |
| Role HTTP checks | Guest, volunteer, organization and administrator pages responded as expected. CSV and PDF export returned 200. Private public-detail ID 1 correctly returned 404. |
| Responsive checks | Home, search, public detail, saved, dashboard and hours; five organization pages; five admin pages checked at 390, 768 and 1280 pixels. No page-width overflow found. Representative screenshots and live controls inspected. Hidden empty upload previews were excluded from broken-visible-image findings. |
| Approval UI | Pending scratch application approved through its confirmation dialog, with queue and status updated. |
| Administrator mutations | HTTP deactivation invalidated an existing volunteer session; self-deactivation was blocked; the volunteer was reactivated. A Contact Us submission appeared in the administrator inbox. |
| Dependency audit | `composer audit --locked --no-interaction` returned no vulnerability advisories. Platform requirement check passed on PHP 8.3.36. Solver target is PHP 8.1.0. |
| PDF contents | Two verified records match CSV names/titles. A nonzero unverified sentinel is absent. Single-page rendering inspected. |
| Integrity queries | All five returned zero rows after mutation and concurrency suites. |

The concurrency observer initially required every worker to appear in `innodb_trx` as LOCK WAIT. MySQL also held workers in its statistics phase. The check now observes their locking queries on server connections while the conflicting lock is held, then checks the actual commit outcomes and persisted state. Timing alone is not treated as proof.

## Reproduction commands

Run from the repository root with a disposable, seeded QA database. On this machine, PHP is at `C:/laragon/bin/php/php-8.3.36-Win32-vs16-x64/php.exe`.

- `php tests/cancellation_regression.php helphive_qa_<suffix>`
- `php tests/registration_concurrency.php helphive_qa_<suffix>`
- `php tests/registration_details.php helphive_qa_<suffix>`
- `node --check public/assets/js/app.js`
- `node --check public/assets/js/admin.js`
- `composer validate --no-check-publish`
- `composer check-platform-reqs`
- `composer audit --locked --no-interaction`
- Run every SELECT in `tests/integrity_check.sql` against the QA database. Each must return zero rows.

Local HTTP and export evidence is retained under `.audit/`, which is excluded from commits. These checks used disposable fixtures. No application database rows were reset.

## Repository checks and remaining decisions

The local identity is `luoijin <aloraine.cs@gmail.com>`. Work is on `fix/qa-cleanup`, with `backup/pre-qa` preserving the original HEAD. The original 19 commits all use that identity for author and committer. No attribution trailers or prohibited tool names were found in existing commit messages. A local commit-message guard removes unwanted attribution trailers without altering signing configuration. No history rewrite was required.

No tracked instruction directories or prompt files were found. Local skills and instructions remain on disk, excluded through `.git/info/exclude`. Source text scans are clean. Two existing approved PNGs contain signed origin metadata. Their treatment remains a publishing decision, and their bytes have not been changed.

## Limits

- PHP 8.1 compatibility was checked through dependency constraints. Runtime tests used PHP 8.3.36, not a separate PHP 8.1 installation.
- Browser checks cover the named pages, sizes and selected controls. They are not a pixel-by-pixel visual comparison or an exhaustive keyboard/accessibility audit.
- All protected actions were inspected. Runtime mutation coverage is strongest for registration, hours, cancellation and application details. Every possible combination of account and administrator inputs was not exhaustively exercised.
- Password reset and social-provider authentication remain unavailable. Full subfolder deployment remains unsupported; use public/ as document root.
- Existing prototype data and legacy helper functions were reported during inspection and retained. No files, routes, views or functions were deleted from the project.
- Apply missing database migrations before deploying the new code. The configured application database has not received migration 009 in this QA pass.
- Final commit/push status is recorded in the delivery response. No merge is authorized until the owner explicitly requests it.
