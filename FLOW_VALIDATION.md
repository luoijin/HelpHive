# HelpHive - Validation and Access Decision Flows

This document records how user input and user permissions are validated today, and the status codes returned. Items marked "gap" are tracked in `docs/KNOWN_GAPS.md`.

## 1. Layers of validation

```mermaid
flowchart TD
    R(["Incoming request"]) --> L1["Layer 1: Router<br/>method + path match, numeric {id} only"]
    L1 --> L2["Layer 2: CSRF<br/>all POST requests"]
    L2 --> L3["Layer 3: Authentication<br/>session user exists"]
    L3 --> L4["Layer 4: Authorization<br/>role allowed for this action"]
    L4 --> L5["Layer 5: Input validation<br/>presence, type, range, whitelist"]
    L5 --> L6["Layer 6: Ownership and state<br/>WHERE organization_id / volunteer_id, status checks"]
    L6 --> L7["Layer 7: Database constraints<br/>UNIQUE, CHECK, FK, ENUM"]
    L7 --> OK(["Action succeeds"])
```

A request stops at the first layer that fails. Layers 6 and 7 exist so that a bug in an earlier layer cannot corrupt data.

## 2. Access decision flow (every protected action)

```mermaid
flowchart TD
    A(["Controller action starts"]) --> B{"Session user exists?"}
    B -- "No" --> B1["302 redirect to /?modal=login"]
    B -- "Yes" --> C{"Role in allowed roles?"}
    C -- "No" --> C1["403 Forbidden"]
    C -- "Yes" --> D{"Action targets a specific record?"}
    D -- "No" --> G["Continue"]
    D -- "Yes" --> E{"Record belongs to this user<br/>or this user's organization?"}
    E -- "No" --> E1["403 or 'no rows updated' flash error"]
    E -- "Yes" --> F{"Record is in an allowed state?"}
    F -- "No" --> F1["Flash error, no change"]
    F -- "Yes" --> G
```

How ownership is checked per area:

| Area | Ownership check |
|---|---|
| Opportunity edit and attendance pages | Controller loads the record and compares `organization_id` to the session user's organization id; 403 on mismatch |
| Opportunity publish, cancel, delete, update | `WHERE id = :id AND organization_id = :oid` in `OpportunityModel` |
| Mark attendance, verify, reject | `JOIN opportunities ... WHERE o.organization_id = :oid` in `HourModel` |
| Claim hours | `JOIN registrations ... WHERE r.volunteer_id = :vid` in `HourModel::claimHours` |
| Cancel registration | `WHERE id = :id AND volunteer_id = :vid` in `RegistrationModel::cancel` |
| Notifications | `markAsRead(id, userId)` scopes to the owning user |

## 3. Field validation matrix

| Endpoint | Field | Rule applied | Failure behavior |
|---|---|---|---|
| `POST /register` | email | non-empty, valid email format (`filter_var`), unique, normalized to lowercase (G-21) | Flash error; duplicate redirects to `/?modal=login` |
| | password | length >= 8, containing both letters and numbers; must match `password_confirmation` (G-22) | Flash error, redirect `/?modal=signup` |
| | first and last name | combined non-empty | Flash error, redirect `/?modal=signup` |
| | role | whitelist `volunteer` or `organization`, else `volunteer` | Coerced to `volunteer` |
| `POST /org/register` | organization_name, location, description | non-empty | Flash error, redirect `/org/register` |
| | contact email | required valid email format | Flash error, redirect `/org/register` |
| | session user | must exist | Flash error, redirect `/?modal=login` |
| | one organization per user | `findByUserId` | Flash info, redirect `/org/dashboard` |
| `POST /login` | email, password | `findByEmail` (case-insensitive) then `password_verify` | Generic error message (G-21) |
| | rate limit | maximum 5 failed attempts per IP + email combination | 15-minute temporary lockout (G-21) |
| | is_active | must be 1; session checked in real time via `Auth::checkSessionUser` (G-23) | "Account deactivated" message, session destroyed |
| `POST /opportunities/{id}/register` | role | volunteer or organization (dual capacity outside own org) | 403 or flash error |
| | opportunity status | must be `published` | `closed` result, flash error |
| | deadline | now must not be after `registration_deadline` | `deadline` result |
| | capacity | count of `registered` rows must be below `capacity` | `full` result |
| | duplicate | `UNIQUE(opportunity_id, volunteer_id)` | `duplicate` result |
| `POST /opportunities/{id}/register` | application details | valid phone; reason/notes at most 2,000 characters; both agreements explicitly accepted | HTTP 422 with preserved input and field errors |
| `POST /register` | location | required; at most 160 characters; persisted on account | Validation flash |
| `POST /volunteer/hours/{id}/claim` | hours | between 0.5 and 24 (G-30) | Flash error |
| | record | must belong to the volunteer, state `unverified`, `pending`, or `rejected` | "Could not claim hours" |
| `POST /org/attendance/{id}` | attendance_status | whitelist `present`, `absent`, `excused`, `pending` | Rejects invalid values with flash error (no silent coercion) (G-28) |
| `POST /org/hours/{id}/verify` | hours_verified | 0.01 to 24 with at most two decimal places (G-29) | Flash error |
| | state | active registration; started event; attendance `present`; state `unverified` or `pending` | "Could not verify hours" |
| `POST /org/hours/{id}/reject` | record | owned active registration; started event; unverified or pending | "Could not reject hours" |
| `POST /org/opportunities/create` and `/edit` | all fields | validate title, dates, capacity, status | Server-side validation with friendly flash errors (G-10) |
| `GET /opportunities` | keyword, cause, location, dates | bound parameters with LIKE wildcard escaping | Clean listing or empty-state |
| `GET /org/reports*` | from, to, period, opportunity | valid ordered dates; recognized period; owned opportunity; bound parameters | Filtered verified-only report or HTTP 400 |
| `POST /admin/users/{id}/toggle` | id | numeric from router; admin role; self-deactivation blocked (G-24) | Rejection flash error if self |

## 4. HTTP status and outcome map

| Situation | Response |
|---|---|
| No route matches | 404 "Not found" |
| POST without a valid CSRF token | 419 "Invalid CSRF token." |
| Guest on a protected route | 302 to `/?modal=login` |
| Authenticated user with the wrong role | 403 "Forbidden" |
| Organization opens another organization's opportunity | 403 "Forbidden: you do not own this opportunity." |
| Validation failure on a form | 302 back to the form with a Flash error |
| Successful POST | 302 (post-redirect-get) with a Flash success or info message |
| Registration success | 200 renders `opportunities/confirmed` |
| Unhandled exception / Error | 500 with custom error page (`app/views/errors/500.php`), debug trace in local mode only (G-26) |

## 5. Hour-integrity validation (the critical rule)

```mermaid
flowchart TD
    A(["Volunteer claims hours"]) --> B{"0 < hours <= 24 and own record?"}
    B -- "No" --> B1["Rejected"]
    B -- "Yes" --> C["hours_claimed set<br/>verification_status = pending"]
    C --> D(["Organization reviews"])
    D --> E{"attendance_status = present?"}
    E -- "No" --> E1["Cannot verify"]
    E -- "Yes" --> F{"hours_verified > 0<br/>and record in unverified or pending?"}
    F -- "No" --> F1["Cannot verify"]
    F -- "Yes" --> G["hours_verified set<br/>verification_status = verified<br/>verified_by, verified_at set"]
    G --> H["Counts in official totals and reports"]
    C --> P["Counts only in pending total<br/>never in verified total or reports"]
```

Three independent barriers keep unverified hours out of official numbers:

1. Query barrier: every total and report query contains `verification_status = 'verified'`.
2. Column barrier: `hours_claimed` (volunteer input) and `hours_verified` (organization-confirmed) are separate columns; totals sum `hours_verified` only.
3. Database barrier: `chk_ah_verified` rejects any row whose `hours_verified` is set while `verification_status` is not `verified`.

## 6. Output and transport protections

| Concern | Protection |
|---|---|
| SQL injection | PDO prepared statements with bound parameters everywhere |
| XSS | `e()` on dynamic output; `json_encode` for data passed to JavaScript |
| CSRF | Token in session, `hash_equals` comparison, hidden field in every POST form |
| Session fixation | `session_regenerate_id(true)` on login |
| Spreadsheet formula injection | Cells starting with `=`, `+`, `-`, `@` are prefixed with an apostrophe in CSV export |
| Enumeration of accounts | Single generic login error |
