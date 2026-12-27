# HelpHive - Organization and Administrator Flows

Covers the organization lifecycle (onboarding, approval, publishing opportunities) and administrator actions. Implemented in `AuthController`, `OrgDashboardController`, `OrgProfileController`, `OrgOpportunityController`, `AdminController`, `OpportunityModel`, `OrganizationModel`, and `UserModel`.

## 1. Organization lifecycle

```mermaid
flowchart TD
    A(["Active volunteer account<br/>with no registration history"]) --> B["Submits validated organization form and logo<br/>POST /org/register"]
    B --> C["organizations row created<br/>is_approved = 0<br/>users.role = organization"]
    C --> D["Admin reviews<br/>/admin/organizations"]
    D --> E{"Decision"}
    E -- "Approve" --> F["is_approved = 1"]
    E -- "Reject" --> G["is_approved = 0, rejected_at set"]
    F --> H["Organization may publish opportunities"]
    F -->|Withdraw approval| G
    G -->|Save valid profile at /org/profile| Pending["rejected_at cleared; awaiting review<br/>role remains organization"]
    Pending --> D
    G -->|Approve from current review| F
```

Pending and rejected organizations can save drafts. Publishing requires approval. Withdrawing approval keeps existing registrations and the owner role. It hides the listings from public search and blocks new registrations until reapproval. Saving a valid rejected profile at `/org/profile` clears `rejected_at` and returns it to pending; the update does not require a change to the profile text.

The approval queue shows the organization profile and owner. Approval requires an active organization account plus a non-empty name, description and location and valid contact email. Each decision includes the displayed status and a fingerprint of name, description, location, contact email and rejection date. The server locks the application and account and rejects stale or repeated decisions. A successful decision attempts one owner notification through `Notify::send`; notification failure is logged without reversing the decision.

## 2. Organization dashboard and profile

| Route | Action | Behavior |
|---|---|---|
| `GET /org/dashboard` | `OrgDashboardController@index` | Organization record, opportunity count, verified hours total (`verifiedTotalForOrg`) |
| `GET /org/profile` | `OrgProfileController@edit` | Shows the organization form (reuses `org/register` view) |
| `POST /org/profile` | `OrgProfileController@update` | Updates owned name, description, type, cause areas, address, contact, representative, and optional logo |

New applications require a JPG or PNG logo, one or more allowed cause areas, organization type, street address, contact phone, website and representative. The upload is validated by MIME type and image decoding, limited to 2 MB, and removed if the database transaction fails.


## 3. Opportunity lifecycle

```mermaid
flowchart TD
    A(["GET /org/opportunities/create"]) --> B["Fill form: title, description, cause area, location,<br/>start, end, registration deadline, capacity, requirements, status"]
    B --> C(["POST /org/opportunities/create"])
    C --> D["OrgOpportunityController::store<br/>orgId from session; validate with OpportunityValidator"]
    D --> Valid{"Fields, dates, capacity and status valid?"}
    Valid -- "No" --> F1["Flash error and return to form"]
    Valid -- "Yes" --> E["Validate optional image; create opportunity<br/>Unapproved organization forced to draft"]
    E --> G{"Saved status"}
    G -- "draft" --> H["Saved as draft<br/>not visible to volunteers"]
    G -- "published" --> I["Visible in search<br/>accepts registrations"]
    H --> J["Edit"]
    I --> J
    J --> K["POST /org/opportunities/{id}/edit<br/>Lock owned opportunity; recount registrations;<br/>validate capacity and draft transition; update"]
    H --> L["POST /publish<br/>Owned draft, approved organization,<br/>open deadline required"]
    L --> I
    H --> M["POST /delete -> deletes drafts only"]
    I --> N["POST /cancel<br/>Listing cancelled; verified registrations retained;<br/>other active registrations cancelled"]
```

Route and method map:

| Route | Method | Model call | Ownership |
|---|---|---|---|
| `GET /org/opportunities` | `index` | `forOrganization(orgId)`, `HourModel::rosterForOrg` | Own opportunities and active registration roster; optional opportunity and status tabs |
| `GET /org/opportunities/create` | `create` | none | organization role |
| `POST /org/opportunities/create` | `store` | `create($data)` | `organization_id` from session |
| `GET /org/opportunities/{id}/edit` | `edit` | `find($id)` then compare `organization_id` | 403 if not owner |
| `POST /org/opportunities/{id}/edit` | `update` | `update($id, $orgId, $data)` | `WHERE id AND organization_id` |
| `POST /org/opportunities/{id}/publish` | `publish` | `publish($id, $orgId)` | Owned draft, approved organization and non-expired registration deadline |
| `POST /org/opportunities/{id}/cancel` | `cancel` | `cancelOpportunity($id, $orgId)` | Owned published opportunity only |
| `POST /org/opportunities/{id}/delete` | `delete` | `deleteDraft($id, $orgId)` | `WHERE ... AND status = 'draft'` |

Creation and editing validate inputs server-side and report validation, upload and persistence failures with flash feedback. The edit model locks the opportunity and its active registrations, rejects capacity below the current count, and blocks draft status while registrations remain. Editing after registration is permitted within these guards; cancelled and completed opportunities cannot be edited.

Event cancellation runs in one transaction. It sets the owned published opportunity to `cancelled` and cancels only active registrations without verified hours. Verified registrations, verification metadata and official totals are preserved. After commit, `OrgOpportunityController::cancel` attempts a cancellation notification for each registration it cancelled. Repeated cancellation returns no successful transition and sends no additional cancellation notices.

## 4. Attendance and verification from the organization side

See `docs/FLOW_REGISTRATION_AND_HOURS.md` sections 5 to 7.

```mermaid
flowchart LR
    A["/org/opportunities<br/>Owned active registration roster"] --> Combined["POST /org/hours/{id}/confirm<br/>Attendance and hours together"]
    A --> B["Attendance page<br/>/org/opportunities/{id}/attendance"]
    B --> C["Mark Present / Absent / Excused"]
    B --> D["Verify hours"]
    B --> E["Reject hours"]
    D --> F["/org/reports<br/>Verified records; CSV/PDF routes"]
    Combined --> F
```

## 5. Administrator actions

Administrators open notifications on `/admin/notifications`. The shared inbox redirects admins there. Read actions use the signed-in owner ID. User activation submits the desired state and keeps the current directory filters.

Contact Us submissions are stored in `contact_messages`. The dashboard shows recent requests, and `/admin/messages` shows the latest 50. Only administrators can read the message inbox.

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
| Home and search | yes | yes | yes | redirected to admin dashboard |
| Published opportunity detail | yes | yes | yes | readable; registration action is role-protected |
| Register for opportunity | login prompt | yes | yes, outside own organization | 403 |
| Volunteer dashboard, registrations and hours | login prompt | yes | yes | 403 |
| Saved and bookmark writes | login prompt | yes | 403 | 403 |
| `/org/*` (except `/org/register` flow) | no | no | yes | no |
| `/admin/*` | no | no | no | yes |
| `/notifications` | no | yes | yes | yes, redirected to `/admin/notifications` |
