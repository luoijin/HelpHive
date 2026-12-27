# Access and ownership QA

This checklist describes the current working-tree implementation. It covers all 63 registered actions, their access and ownership checks, and the route/view reference inventory. Source inspection establishes the guards below; unchecked boxes are runtime checks still to complete. Existing reports may describe earlier code and should not be treated as the current implementation status.

## Shared checks

| Check | Expected behavior | Evidence |
|---|---|---|
| [ ] | A deleted or inactive account loses authenticated access on its next request; current name and role are refreshed. | `app/utils/Auth.php:29`, called by `public/index.php:57`. |
| [ ] | A protected action redirects a guest to login; a signed-in account with the wrong role receives 403. | `Auth::requireLogin()` and `Auth::requireRole()` in `app/utils/Auth.php`. |
| [ ] | Every POST without a matching session CSRF token receives 419 before dispatch. | `public/index.php:63`; `app/utils/Csrf.php`. |
| [ ] | An unsupported method/path combination receives 404; dynamic route IDs accept digits only. | Route matching in `public/index.php:65`; definitions in `config/routes.php`. |

Roles: **Public** includes guests and signed-in accounts unless a redirect is stated; **AUTH** means any authenticated role; **V** means volunteer; **O** means organization; **A** means administrator. All POST rows inherit the shared CSRF check. Organization approval is required for publication and new registrations, not for every organization action.

For each action, exercise the allowed role and a guest/wrong-role request where applicable. For an owner-scoped action, repeat with a second account's ID and confirm that private data is not returned and no row changes. A rejection may be a redirect, a validation response, or an unchanged row rather than 403. An unchecked row does not mean its source guard is missing.

## Per-action checklist

The owner column identifies the enforced relationship, not an ID supplied by the request. `{id}` denotes an opportunity unless the row explicitly identifies a registration, notification, account, or organization application.

| Check | Method and route | Action | Access | Owner / data scope | State and validation checks |
|---|---|---|---|---|---|
| [ ] | GET `/` | `HomeController@index` | Public | No private resource. | A redirects to admin dashboard. |
| [ ] | GET `/about` | `HomeController@about` | Public | No private resource. | Informational page. |
| [ ] | GET `/faqs` | `HomeController@faqs` | Public | No private resource. | Informational page. |
| [ ] | GET `/contact` | `HomeController@contact` | Public | Current session's retained form values. | Contact form. |
| [ ] | POST `/contact` | `HomeController@submitContact` | Public | Sender account ID comes from session; guest sender ID is null. | Name/email/message validation and subject allowlist. |
| [ ] | GET `/terms` | `HomeController@terms` | Public | No private resource. | Informational page. |
| [ ] | GET `/privacy` | `HomeController@privacy` | Public | No private resource. | Informational page. |
| [ ] | GET `/account/settings` | `AccountController@index` | AUTH | Account ID comes from session. | Own settings only. |
| [ ] | GET `/profile` | `AccountController@showProfile` | AUTH | Account, hours and history use session account ID. | Own profile only. |
| [ ] | POST `/profile` | `AccountController@updateProfile` | AUTH | Update uses session account ID; SQL requires active account. | Phone/bio limits; allowed causes and skills. |
| [ ] | POST `/account/settings/profile` | `AccountController@profile` | AUTH | Update uses session account ID; SQL requires active account. | Name/email/location limits, language allowlist, duplicate-email failure handling. |
| [ ] | POST `/account/settings/password` | `AccountController@password` | AUTH | Own active account only. | Current password required; new password length and confirmation checked. |
| [ ] | GET `/account/settings/export` | `AccountController@export` | AUTH | Account and related queries use session owner/viewer ID; organization opportunities use own organization ID. | Password hash omitted; response disables caching. Private registration details are limited to the participant or hosting organization owner. |
| [ ] | POST `/account/settings/delete` | `AccountController@delete` | V/O | DELETE uses session account ID and excludes admin role. | Current password required; controller also rejects A. |
| [ ] | GET `/register` | `AuthController@showRegister` | Public | Existing organization lookup uses current account ID. | Standard signup redirects signed-in accounts; organization branch redirects A or an existing organization owner. |
| [ ] | POST `/register` | `AuthController@register` | Guest signup; V/O organization branch | Signup creates V; organization application belongs to session account. | Signup fields/password/confirmation checked, location persisted. Conversion locks active V account and rejects registration history or existing organization. |
| [ ] | GET `/org/register` | `AuthController@showRegisterOrg` | Public | Same account/profile lookup as organization branch of `showRegister`. | Guest landing page or signed-in application form; A/existing organization redirected. |
| [ ] | POST `/org/register` | `AuthController@registerOrg` | V/O initially | Delegates to organization registration for session account. | Transaction ultimately requires active V without registration history; organization fields and logo validated. |
| [ ] | GET `/login` | `AuthController@showLogin` | Public | No target account selected by URL. | Signed-in accounts redirected; guests directed to login form. |
| [ ] | POST `/login` | `AuthController@login` | Public | Account identified by submitted email and verified password. | Active account required; session/database attempt throttles; role-specific destination. |
| [ ] | POST `/logout` | `AuthController@logout` | Public | Clears current session only. | No explicit login requirement; valid CSRF still required. |
| [ ] | GET `/opportunities` | `OpportunityController@index` | Public | Public listings only; saved IDs use session V account. | A redirected. Published status, approved organization and active host required; deadline filter unless closed listings requested. |
| [ ] | GET `/opportunities/{id}` | `OpportunityController@show` | Public, including A | Public listing lookup; saved state uses session V account. | Published status, approved organization and active host required; otherwise 404. No admin redirect in this action. |
| [ ] | GET `/opportunities/{id}/register` | `RegistrationController@showRegister` | V/O | O cannot register for its own organization. | Public listing predicates, open deadline and remaining capacity. |
| [ ] | POST `/opportunities/{id}/save` | `VolunteerController@saveOpportunity` | V | Bookmark owner is session user. | Published target, approved organization, active host and active V checked; transaction and duplicate guard. |
| [ ] | POST `/opportunities/{id}/unsave` | `VolunteerController@unsaveOpportunity` | V | DELETE requires session user ID and opportunity ID. | Removal remains available after listing becomes unavailable. |
| [ ] | POST `/opportunities/{id}/register` | `RegistrationController@store` | V/O | Applicant is session user; controller and SQL prevent registering for own organization. | Phone/text/explicit consent validated; transaction checks active applicant/host, approved organization, published status, deadline, duplicate and capacity; saves private application details. |
| [ ] | POST `/registrations/{id}/cancel` | `RegistrationController@cancel` | V/O | Registration's `volunteer_id` must equal session user ID. | Verified registrations excluded by SQL. `{id}` is registration ID. |
| [ ] | GET `/volunteer/dashboard` | `VolunteerController@dashboard` | V/O | Registration and hour queries use session user ID. | Verified and pending totals kept separate. |
| [ ] | GET `/volunteer/registrations` | `VolunteerController@registrations` | V/O | Registration query uses session user ID. | Own registration history. |
| [ ] | GET `/volunteer/saved` | `VolunteerController@saved` | V | Bookmark query uses session user ID. | Unavailable entries withhold private listing details. |
| [ ] | GET `/volunteer/hours` | `VolunteerController@hours` | V/O | History and total queries use session user ID. | Active registrations for history/totals; verified and pending kept separate. |
| [ ] | POST `/volunteer/hours/{id}/claim` | `VolunteerController@claimHours` | V/O | Registration's `volunteer_id` must equal session user ID. | Active registration, started event, attendance not absent, unverified/pending/rejected status; 0.5–24 hours. `{id}` is registration ID. |
| [ ] | GET `/org/dashboard` | `OrgDashboardController@index` | O | Organization found by session user ID; related queries use its ID. | Missing profile produces empty organization data. |
| [ ] | GET `/org/profile` | `OrgProfileController@edit` | O | Organization lookup uses session user ID. | Own application/profile form. |
| [ ] | POST `/org/profile` | `OrgProfileController@update` | O | Both core and detail UPDATEs require own organization ID and session user ID. | Validated fields/upload; transaction; `rejected_at` cleared even when core fields are unchanged. |
| [ ] | GET `/org/opportunities` | `OrgOpportunityController@index` | O | Own organization opportunities and roster; selection restricted to owned IDs. | Registration/verification tab allowlist. |
| [ ] | GET `/org/opportunities/create` | `OrgOpportunityController@create` | O | Organization loaded by session user ID. | Own organization context. |
| [ ] | POST `/org/opportunities/create` | `OrgOpportunityController@store` | O | Organization ID assigned server-side from session owner's profile. | Validated fields/image; unapproved organizations forced to draft; SQL rechecks approval for published insert. |
| [ ] | GET `/org/opportunities/{id}/edit` | `OrgOpportunityController@edit` | O | Listing's organization ID must equal own organization ID. | Cancelled/completed listings blocked. |
| [ ] | POST `/org/opportunities/{id}/edit` | `OrgOpportunityController@update` | O | Controller ownership check; model locks opportunity by ID and own organization ID. | Editable status and approval checked; transaction locks current active registrations, rechecks capacity and blocks draft with registrations. Q-03 corrected in current source. |
| [ ] | POST `/org/opportunities/{id}/publish` | `OrgOpportunityController@publish` | O | Controller and SQL require owned opportunity. | Draft only; approved organization; open registration deadline. |
| [ ] | POST `/org/opportunities/{id}/cancel` | `OrgOpportunityController@cancel` | O | Opportunity and affected registration queries scoped to own organization. | Published only; transaction cancels/notifies unverified participants; verified registrations remain registered. |
| [ ] | POST `/org/opportunities/{id}/delete` | `OrgOpportunityController@delete` | O | Controller ownership check; DELETE requires own organization ID. | Draft only. |
| [ ] | GET `/org/opportunities/{id}/attendance` | `AttendanceController@index` | O | Opportunity ownership checked before loading organization-scoped roster. | Roster includes registered and cancelled records; listing is not proof that a write is allowed. |
| [ ] | POST `/org/attendance/{id}` | `AttendanceController@mark` | O | SQL joins registration's opportunity to own organization ID. | Allowed attendance values; active registration and started event in SELECT and UPDATE; verified records blocked. Q-01 corrected in current source. `{id}` is registration ID. |
| [ ] | POST `/org/hours/{id}/verify` | `AttendanceController@verify` | O | SQL joins registration's opportunity to own organization ID. | Active registration, started event, present attendance, unverified/pending status; positive hours at most 24. Q-01 corrected in current source. `{id}` is registration ID. |
| [ ] | POST `/org/hours/{id}/confirm` | `AttendanceController@confirm` | O | Controller checks registration's organization; transaction locks owned record. | Active registration, started event, nonverified record; attendance allowlist, notes limit; present hours 0.01–24 with at most two decimals. `{id}` is registration ID. |
| [ ] | POST `/org/hours/{id}/reject` | `AttendanceController@reject` | O | SQL joins registration's opportunity to own organization ID. | Unverified/pending only; no active-registration or event-time predicate. `{id}` is registration ID. |
| [ ] | GET `/org/reports` | `ReportController@index` | O | Session organization ID scopes rows and roster; opportunity selection accepted only from owned IDs. | Valid date/period filters; report rows require verified hours and active registrations. Roster also includes unverified participants. |
| [ ] | GET `/org/reports/export/csv` | `ReportController@csv` | O | Session organization ID scopes report; owned opportunity filter. | Same date validation; verified active-registration rows only; formula-prefix escaping in CSV. |
| [ ] | GET `/org/reports/export/pdf` | `ReportController@pdf` | O | Organization loaded by session user ID; report restricted to its ID. | Same date/owned opportunity filters and verified active-registration rows; HTML escaped, remote resources disabled. |
| [ ] | GET `/admin/notifications` | `NotificationController@adminInbox` | A | Inbox uses current admin's session user ID. | Shared inbox renderer with admin layout. |
| [ ] | GET `/notifications` | `NotificationController@index` | AUTH | Inbox uses session user ID. | A redirected to admin inbox; destinations filtered by current role. |
| [ ] | POST `/notifications/{id}/read` | `NotificationController@read` | AUTH | UPDATE requires notification ID and session user ID. | Another account's notification remains unchanged. `{id}` is notification ID. |
| [ ] | POST `/notifications/read-all` | `NotificationController@readAll` | AUTH | UPDATE restricted to session user ID. | Other accounts' notices remain unchanged. |
| [ ] | GET `/admin/dashboard` | `AdminController@dashboard` | A | Platform-wide data intentionally available to A; no owner restriction. | Explicit role guard before queries; bounded calendar date. |
| [ ] | GET `/admin/messages` | `AdminController@messages` | A | Platform contact inbox intentionally available to A. | Explicit role guard before query. |
| [ ] | GET `/admin/users` | `AdminController@users` | A | Platform account directory intentionally available to A. | Explicit role guard; search length and role allowlist. |
| [ ] | POST `/admin/users/{id}/toggle` | `AdminController@toggleUser` | A | Target may be another account; self-deactivation blocked in controller and SQL. | Positive ID, existing account, explicit desired state 0/1; already matching state refused. `{id}` is account ID. |
| [ ] | GET `/admin/organizations` | `AdminController@organizations` | A | Platform application queue intentionally available to A. | Explicit role guard; status filter allowlist. |
| [ ] | POST `/admin/organizations/{id}/approve` | `AdminController@approveOrg` | A | Locks target application and its owner; UPDATE retains application-owner relationship. | Expected review state and core-field snapshot must match; O owner, active account and valid core application fields required; repeated approval blocked. `{id}` is organization ID. |
| [ ] | POST `/admin/organizations/{id}/reject` | `AdminController@rejectOrg` | A | Locks target application and its owner; UPDATE retains application-owner relationship. | Expected review state and core-field snapshot must match; O owner required; repeated rejection blocked. May withdraw approval. `{id}` is organization ID. |

## Corrections to earlier findings

These are current source observations, not a claim that the runtime regression checks below have passed. Q1/Q3 refer to Q-01/Q-03 in the earlier report.

| Finding | Current evidence | Current conclusion | Runtime follow-up |
|---|---|---|---|
| Q-01: attendance/verification before start or after cancellation | `app/models/HourModel.php:108`, `:128`, `:149` now require `r.status = 'registered'` and `o.start_at <= NOW()`. Attendance returns the UPDATE row count when a change is attempted. | Earlier missing-guard finding is addressed in source for both mark and verify. Confirm already checks active registration/start time at line 50. Reject remains owner-scoped and verification-state-scoped without those timing/registration predicates. | [ ] Future and cancelled registrations cannot be marked or verified; started active records can; foreign organization IDs cannot modify records. |
| Q-02: cancellation removes certified service | `app/models/OpportunityModel.php:291`, `:304` exclude verified records from affected-recipient selection and cancellation UPDATE. | Current code preserves certified registrations and their official totals while cancelling the opportunity and unverified registrations. | [ ] Cancel an event containing both verified and unverified participants; confirm only unverified participants are cancelled/notified and verified totals/exports stay unchanged. |
| Q-03: edit races with registration | `app/models/OpportunityModel.php:189` starts a transaction; lines 191 and 198 lock the owned opportunity and current active registrations; line 201 rechecks capacity and draft transition before UPDATE. `RegistrationModel::register()` also locks the opportunity. | Earlier unprotected-update finding is addressed in source. Controller prechecks remain for feedback; the model now performs the authoritative checks under transaction. | [ ] Interleave registration with capacity reduction and with a draft transition; capacity must not fall below active registrations and a draft must not acquire registrations. |
| Q-04: additional-field edit fails to resubmit rejection | `app/models/OrganizationModel.php:75` clears `rejected_at` for the owned application without requiring a core-field change. | Earlier resubmission predicate is removed. | [ ] Correct only a rejected application's website/phone/logo and confirm pending status after submission. |
| Q-05: signup drops location | `app/controllers/AuthController.php:231` passes location to creation; `app/models/UserModel.php:65` includes it in INSERT. | Location persistence is present in source. | [ ] Sign up with a distinctive city and confirm the same value in settings and account export. |
| Q-06: PDF dependency unavailable | Dependency manifest, lockfile and `vendor/autoload.php` exist; the PDF class loads successfully. `app/utils/exporters/PdfExporter.php` disables remote resources. | Earlier missing-dependency condition is no longer present in this checkout. | [ ] Download a PDF through the authenticated route and verify organization scope, dates, verified rows and readable output. |

Additional owner evidence: `RegistrationModel::privateDetailsForViewer()` requires an active viewer and either the registration's participant ID or the hosting organization's owner ID. `NotificationModel::markAsRead()` requires both notice and owner IDs. Account updates/deletion use the session account ID; organization profile updates use both organization and owner IDs. Direct model lookup methods such as `find()` and `findById()` are not authorization boundaries by themselves.

## Route and view reference inventory

The checks below inspect dispatch targets and source references without invoking application routes or changing data. View reachability includes both notification branches, default/explicit layouts, the exception page and recursive partial includes. A view does not require its own route to be in use.

| Check | Scope | Proven result |
|---|---|---|
| [x] | Route coverage | 63 route entries resolve to 63 distinct existing public controller methods. No missing dispatch target was found. |
| [x] | Dynamic parameters | Every dynamic route segment matches its handler's parameter name and `int` type; parameter counts match. |
| [x] | Additional public controller methods | `NotificationController::destinationForRole()` is the only public method outside the route table. It is called by the inbox renderer, so it is a used helper, not an orphan action. |
| [x] | Views, layouts and error page | All 42 PHP files under `app/views` are reachable through the inspected reference graph. No missing referenced view/include or unreferenced view file was found. |
| [x] | Default and admin layouts | `app/utils/helpers.php` selects `layouts/main` by default; admin actions and the admin inbox select `layouts/admin`. Both files exist. |
| [x] | Notification views | Both `admin/notifications` and `notifications/index` are explicit branches in `NotificationController::inbox()` and both exist. |
| [x] | Error view | `public/index.php` references `errors/500.php`; it exists and is an exception-handler entry point. |
| [x] | Shared partials | All direct include targets listed below exist and are reachable. No deletion is proposed. |

| Referencing view | Included partial |
|---|---|
| `layouts/main.php` | `layouts/header.php`, `layouts/user_sidebar.php`, `layouts/footer.php`, `layouts/modals.php` |
| `admin/dashboard.php`, `admin/organizations.php` | `admin/review.php` |
| `admin/users.php` | `admin/directory.php` |
| `opportunities/index.php`, `volunteer/saved.php` | `opportunities/card.php` |
| `opportunities/card.php`, `opportunities/show.php` | `opportunities/bookmark.php` |
| `org/create_opportunity.php`, `org/edit_opportunity.php` | `org/opportunity_form.php` |

Reference reachability does not establish that every conditional view branch has rendered successfully. Browser behavior, full mutation coverage, concurrent-request execution and database migration equivalence remain separate checks. Use isolated fixtures or rollback for data-changing checks and preserve existing project data.
