# HelpHive - Authentication Flows

Covers volunteer registration, organization registration, login, logout, and session handling. Implemented in `app/controllers/AuthController.php`, `app/utils/Auth.php`, `app/models/UserModel.php`, and `app/models/OrganizationModel.php`.

The organization form now stores type, cause areas, address, phone, website and representative fields on `organizations`. Its required JPG or PNG logo is validated by `OrgLogo` and discarded on transaction failure. The existing role change and duplicate checks remain inside the registration transaction. Account settings have separate authenticated routes for profile, password, export and account deletion.

## 1. Overview: who can do what

```mermaid
flowchart TD
    Start(["Visitor"]) --> Q{"Has an account?"}
    Q -- "No" --> Reg["Sign up as volunteer<br/>POST /register"]
    Q -- "Yes" --> Log["Log in<br/>POST /login"]
    Reg --> VolHome["Logged in as volunteer"]
    Log --> Role{"users.role"}
    Role -- "volunteer" --> VD["/volunteer/dashboard"]
    Role -- "organization" --> OD["/org/dashboard"]
    Role -- "admin" --> AD["/admin/dashboard"]
    VolHome --> Want{"Represents an organization?"}
    Want -- "Yes" --> OrgReg["Register organization<br/>POST /org/register"]
    OrgReg --> Pending["Role becomes organization<br/>is_approved = 0, awaiting admin"]
    Pending --> OD
```

There is no public administrator registration. Administrator accounts are created in the database (seed data or manual insert).

## 2. Volunteer registration (`POST /register`)

Volunteer registration uses `#signup-modal`; `GET /register` opens it through a redirect. The modal submits a hidden `role=volunteer`, not a visible role selector. The controller accepts `volunteer` or `organization` and coerces other values to `volunteer`; organization registration is a separate authenticated step.

```mermaid
flowchart TD
    A(["Submit sign-up modal<br/>names, email, location, password,<br/>password_confirmation, return_to, csrf"]) --> B{"CSRF token valid?"}
    B -- "No" --> B1["419 Invalid CSRF token"]
    B -- "Yes" --> C["trim names and email"]
    C --> D{"valid email, names and location<br/>AND password >= 8 with letters and digits<br/>AND confirmation matches?"}
    D -- "No" --> D1["Flash error<br/>redirect return_to?modal=signup"]
    D -- "Yes" --> E{"UserModel::findByEmail<br/>already exists?"}
    E -- "Yes" --> E1["Flash error<br/>redirect return_to?modal=login"]
    E -- "No" --> F["password_hash(PASSWORD_DEFAULT)"]
    F --> G["UserModel::create(role = volunteer)<br/>INSERT users"]
    G --> H["UserModel::findById"]
    H --> I["Auth::login<br/>session_regenerate_id(true)<br/>store id, name, role"]
    I --> J["Flash success<br/>redirect return_to or /opportunities"]
```

Rules applied:

| Field | Rule |
|---|---|
| `first_name` + `last_name` | Both required; joined and trimmed; full name at most 120 characters |
| `email` | Trimmed, lowercased, and validated with `filter_var(..., FILTER_VALIDATE_EMAIL)`; must be unique (checked in code and by the `UNIQUE` index) |
| `location` | Required, trimmed, at most 160 characters; passed to `UserModel::create` |
| `password` | Minimum 8 characters containing both letters and numbers; must match `password_confirmation`; hashed with `PASSWORD_DEFAULT` |
| `role` | Forced to `volunteer` for this path; the client cannot create an admin |

## 3. Organization registration (`POST /org/register`)

Organization registration is a second step for an account that already exists. Submission requires a volunteer or organization session. Creating the organization additionally requires an active volunteer account with no registration history, checked while the account and history are locked in a transaction. Even cancelled registrations prevent onboarding on that account. An existing organization redirects to its dashboard.

```mermaid
flowchart TD
    A(["Visitor opens /org/register<br/>or /register?role=organization"]) --> B{"Logged in?"}
    B -- "No" --> B1["Show org/guest page<br/>explains: create account or log in first"]
    B -- "Yes" --> C{"User already has<br/>an organization row?"}
    C -- "Yes" --> C1["Flash info<br/>redirect /org/dashboard"]
    C -- "No" --> D["Show org/register form"]
    D --> E(["Submit organization form<br/>POST /org/register, csrf"])
    E --> F{"CSRF valid?"}
    F -- "No" --> F1["419"]
    F -- "Yes" --> G{"Volunteer or organization session?"}
    G -- "No" --> G1["Guest: /?modal=login<br/>Other role: 403"]
    G -- "Yes" --> H{"Required profile, contact,<br/>cause and representative fields valid?"}
    H -- "No" --> H1["Flash error<br/>redirect /org/register"]
    H -- "Yes" --> I{"findByUserId<br/>already exists?"}
    I -- "Yes" --> I1["Flash info<br/>redirect /org/dashboard"]
    I -- "No" --> J["Validate logo and start transaction"]
    J --> Eligible{"Active volunteer with no registrations?"}
    Eligible -- "No" --> Stop["Rollback; flash error; redirect /"]
    Eligible -- "Yes" --> K["Create organization and store detail fields<br/>is_approved = 0"]
    K --> L["Set role to organization and commit"]
    L --> M["Refresh session user"]
    M --> N["Flash success: awaiting administrator approval<br/>redirect /org/dashboard"]
```

Effects to be aware of:

- The role changes to `organization` before approval. Organization accounts can use the volunteer dashboard, registrations and hours, and register outside their own organization. Saved opportunities and bookmark writes remain volunteer-only.
- Organization type and cause areas are stored in dedicated `organization_type` and `cause_areas` fields; they are not prepended to the description.
- Approval uses `organizations.is_approved`; `rejected_at` distinguishes a rejected application from one awaiting review. Rejection and withdrawal of approval retain the organization role and profile access.

## 4. Login (`POST /login`)

Login is modal-based (`#login-modal`).

```mermaid
flowchart TD
    A(["Submit login modal<br/>email, password, return_to, csrf"]) --> B{"CSRF valid?"}
    B -- "No" --> B1["419"]
    B -- "Yes" --> C["trim & lowercase email"]
    C --> D{"Too many failed attempts?"}
    D -- "Yes" --> D1["Flash: Temporarily locked<br/>redirect return_to?modal=login"]
    D -- "No" --> E["UserModel::findByEmail"]
    E --> F{"user found<br/>AND password_verify OK?"}
    F -- "No" --> F1["Flash: Invalid email or password<br/>redirect return_to?modal=login"]
    F -- "Yes" --> G{"users.is_active = 1?"}
    G -- "No" --> G1["Flash: account deactivated<br/>redirect return_to?modal=login"]
    G -- "Yes" --> H["Auth::login<br/>session_regenerate_id(true)<br/>session user = id, name, role"]
    H --> I["Flash: Welcome back"]
    I --> J{"role"}
    J -- "organization" --> J1["redirect /org/dashboard"]
    J -- "admin" --> J2["redirect /admin/dashboard"]
    J -- "volunteer" --> J3["redirect return_to or /volunteer/dashboard"]
```

Design notes:

- A single generic message is shown for an unknown email and for a wrong password, so the form does not reveal which emails exist.
- The active check runs after the password check, so a deactivated user sees the deactivation message only with the correct password.
- `GET /login` redirects to `/` when a session already exists.

## 5. Logout (`POST /logout`)

```mermaid
flowchart LR
    A(["POST /logout + csrf"]) --> B["Auth::logout<br/>clear $_SESSION<br/>session_destroy"]
    B --> C["redirect /"]
```

Logout is a POST so that a link on another site cannot log a user out.

## 6. Session lifecycle and access checks

```mermaid
sequenceDiagram
    participant B as Browser
    participant S as Session store
    participant C as Controller

    B->>C: POST /login (valid credentials)
    C->>S: session_regenerate_id(true)
    C->>S: set user = id, name, role
    C-->>B: Set-Cookie (HttpOnly, SameSite=Lax) + redirect
    B->>C: GET /volunteer/dashboard (cookie)
    C->>S: Auth::boot rechecks active state, role and name against database
    alt no user
        C-->>B: redirect /?modal=login
    else role not allowed
        C-->>B: 403 Forbidden
    else allowed
        C-->>B: page
    end
    B->>C: POST /logout
    C->>S: clear and destroy
    C-->>B: redirect /
```

| Helper | Behavior |
|---|---|
| `Auth::boot()` | Sets cookie params (HttpOnly, SameSite=Lax), starts the session, and re-verifies session user against DB; called once in `public/index.php` |
| `Auth::checkSessionUser()` | Re-reads user row from database; immediately logs out deactivated users (`is_active = 0`) and synchronizes role and name updates (G-23) |
| `Auth::login($user)` | Regenerates the session id and stores `id`, `name`, `role` |
| `Auth::user()` / `Auth::id()` | Read the session user |
| `Auth::requireLogin()` | Reads the session already checked during boot and redirects guests to `/?modal=login` |
| `Auth::requireRole(...$roles)` | Calls `requireLogin`, then returns 403 if the role is not in the list |
| `Auth::logout()` | Clears and destroys the session |

## 7. Role and landing summary

| Role | Can register via | Lands on after login | Typical area |
|---|---|---|---|
| Volunteer | Sign Up modal | `/volunteer/dashboard` (or return page) | `/volunteer/*`, `/opportunities`, `/notifications` |
| Organization | `/org/register` from an eligible active volunteer account | `/org/dashboard` | `/org/*`, volunteer dashboard/registrations/hours, `/notifications`; no Saved access |
| Admin | database only | `/admin/dashboard` | `/admin/*`, `/notifications` |
