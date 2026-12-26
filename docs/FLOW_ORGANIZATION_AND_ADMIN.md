# HelpHive - Organization and Administrator Flows

Covers the organization lifecycle (onboarding, approval, publishing opportunities) and administrator actions. Implemented in `AuthController`, `OrgDashboardController`, `OrgProfileController`, `OrgOpportunityController`, `AdminController`, `OpportunityModel`, `OrganizationModel`, and `UserModel`.

## 1. Organization lifecycle

```mermaid
flowchart TD
    A(["Registered volunteer account"]) --> B["Submits organization form<br/>POST /org/register"]
    B --> C["organizations row created<br/>is_approved = 0<br/>users.role = organization"]
    C --> D["Admin reviews<br/>/admin/organizations"]
    D --> E{"Decision"}
    E -- "Approve" --> F["is_approved = 1"]
    E -- "Reject" --> G["is_approved = 0, rejected_at set"]
    F --> H["Organization publishes opportunities"]
    G -->|Owner corrects profile| C
```

Pending and rejected organizations can save drafts. Publishing requires approval. Withdrawing approval keeps existing registrations and the owner role. It hides the listings from public search and blocks new registrations until reapproval. A changed rejected application submitted at `/org/profile` returns to pending.

The approval queue shows the organization profile and owner. Approval requires an active organization account and a complete profile. Each decision includes the displayed status and a fingerprint of the profile. The server locks the application and account, checks the submitted details, and sends the owner one notification after a successful change.

## 2. Organization dashboard and profile

| Route | Action | Behavior |
|---|---|---|
| `GET /org/dashboard` | `OrgDashboardController@index` | Organization record, opportunity count, verified hours total (`verifiedTotalForOrg`) |
| `GET /org/profile` | `OrgProfileController@edit` | Shows the organization form (reuses `org/register` view) |
| `POST /org/profile` | `OrgProfileController@update` | Updates name, description, contact email, location of the organization owned by the session user |


## 3. Opportunity lifecycle

```mermaid
flowchart TD
    A(["GET /org/opportunities/create"]) --> B["Fill form: title, description, cause area, location,<br/>start, end, registration deadline, capacity, requirements, status"]
    B --> C(["POST /org/opportunities/create"])
    C --> D["OrgOpportunityController::store<br/>orgId from session user<br/>trim fields, apply defaults"]
    D --> E["OpportunityModel::create"]
    E --> F{"DB constraints pass?<br/>capacity > 0, end > start,<br/>deadline <= start, valid status"}
    F -- "No" --> F1["PDOException (no friendly handling yet)"]
    F -- "Yes" --> G{"status"}
    G -- "draft" --> H["Saved as draft<br/>not visible to volunteers"]
    G -- "published" --> I["Visible in search<br/>accepts registrations"]
    H --> J["Edit"]
    I --> J
    J --> K["POST /org/opportunities/{id}/edit<br/>UPDATE ... WHERE id AND organization_id"]
    H --> L["POST /publish -> status = published"]
    H --> M["POST /delete -> deletes drafts only"]
    I --> N["POST /cancel -> status = cancelled"]
    H --> N
```

Route and method map:

| Route | Method | Model call | Ownership |
|---|---|---|---|
| `GET /org/opportunities` | `index` | `forOrganization(orgId)` | Own opportunities only |
| `GET /org/opportunities/create` | `create` | none | organization role |
| `POST /org/opportunities/create` | `store` | `create($data)` | `organization_id` from session |
| `GET /org/opportunities/{id}/edit` | `edit` | `find($id)` then compare `organization_id` | 403 if not owner |
| `POST /org/opportunities/{id}/edit` | `update` | `update($id, $orgId, $data)` | `WHERE id AND organization_id` |
| `POST /org/opportunities/{id}/publish` | `publish` | `setStatus($id, $orgId, 'published')` | `WHERE id AND organization_id` |
| `POST /org/opportunities/{id}/cancel` | `cancel` | `setStatus($id, $orgId, 'cancelled')` | `WHERE id AND organization_id` |
| `POST /org/opportunities/{id}/delete` | `delete` | `deleteDraft($id, $orgId)` | `WHERE ... AND status = 'draft'` |

Cancelling does not currently notify registered volunteers or cancel their registrations (see gaps).

## 4. Attendance and verification from the organization side

See `docs/FLOW_REGISTRATION_AND_HOURS.md` sections 5 to 7. In short:

```mermaid
flowchart LR
    A["/org/opportunities"] --> B["Attendance page<br/>/org/opportunities/{id}/attendance"]
    B --> C["Mark Present / Absent / Excused"]
    B --> D["Verify hours"]
    B --> E["Reject hours"]
    D --> F["/org/reports<br/>CSV and PDF export"]
```

## 5. Administrator actions

Administrators open notifications on `/admin/notifications`. The shared inbox redirects admins there. Read actions use the signed-in owner ID. User activation submits the desired state and keeps the current directory filters.

```mermaid
flowchart TD
    A(["Admin logs in"]) --> B["/admin/dashboard<br/>users count, pending organizations,<br/>platform verified hours"]
    B --> C["/admin/users"]
    B --> D["/admin/organizations"]
    C --> C1["POST /admin/users/{id}/toggle<br/>set requested active state"]
    D --> D1["POST /admin/organizations/{id}/approve<br/>is_approved = 1"]
    D --> D2["POST /admin/organizations/{id}/reject<br/>is_approved = 0"]
    C1 --> E["Deactivated user cannot log in again"]
```

| Action | Effect | Notes |
|---|---|---|
| Toggle user | `users.is_active = :active` | Blocks future logins; open sessions are immediately terminated via `Auth::checkSessionUser` (G-23). Administrator self-deactivation is strictly blocked (G-24) |
| Approve organization | `organizations.is_approved = 1` | Clears the rejection date and notifies the organization owner |
| Reject organization | `organizations.is_approved = 0` | Records the rejection date, retains organization access and notifies the owner |

See the README for local demo accounts. A fresh seed includes an application awaiting review.

## 6. Who sees what

| Page group | Guest | Volunteer | Organization | Admin |
|---|---|---|---|---|
| Home, search, detail | yes | yes | yes | yes |
| Register for opportunity | no (login prompt) | yes | no (403) | no (403) |
| `/volunteer/*` | no | yes | no | no |
| `/org/*` (except `/org/register` flow) | no | no | yes | no |
| `/admin/*` | no | no | no | yes |
| `/notifications` | no | yes | yes | yes |
