# Manual UI test plan

## Current account and contact additions

- At 1280px and 390px, inspect the public and admin header alignment, notification popover, initials avatar, and the user sidebar. Follow each link and verify the highlighted destination.
- Compare active, deactivated, approved, rejected and pending admin icons and text labels. Verify status meaning is visible with color disabled.
- Submit Contact Us with valid and invalid name, email, subject and message. Confirm a valid message appears on the admin dashboard and full Messages page. Confirm guest and volunteer access to Messages redirects or returns a role error.
- Open Terms and Privacy from the footer and organization form. Check each page at both widths.
- Register an organization with a JPG or PNG logo and every required field. Try missing cause, invalid website, oversized or wrong image type, and duplicate submission. Confirm saved values on the profile page and existing owner checks.
- Edit account name, email, location and preferences. Try invalid email and duplicate email. Change password with wrong and correct current password, export account details, and test deletion only with a disposable account.

Run the site at 1280px and 390px with the seeded administrator, volunteer and organization accounts. Use a separate disposable account for activation checks. Record Pass, Fail or Blocked with a screenshot for each width.

| ID | At both widths, verify |
|---|---|
| A1 | Admin dashboard contains no welcome heading. |
| A2 | The empty approval queue has no “All applications reviewed” title and retains the reviewed organizations display. |
| A3 | The rail touches the left, top and bottom viewport edges and content clears its offset. |
| A4 | Open the menu. The drawer reaches the top and bottom edges without a rounded frame or border. Escape and Close return focus. |
| A5 | Admin header has no notification icon. Direct `/notifications` opens `/admin/notifications`. Volunteer and organization notifications remain available. |
| A6 | Community impact has no clock icon. The verified hours number matches the verified hours report. |
| A7 | Open the profile menu and the role select. Check hover, focus, selected item, Escape and keyboard navigation. |
| A8 | Scroll the page, menu, and Your week. Scrollbars remain visible and usable. |
| A9 | Organizations, Users and Notifications use matching outer margins, card padding and section gaps. |
| A10 | Switch repeatedly between Users, Organizations and Notifications. The header search retains the same center position. Repeat at 820px and 610px. |
| A11 | Check active and deactivated user avatars and text labels, pending, approved and rejected organization icons and labels, and green volunteer and yellow organization dashboard indicators. |

## Admin action checks

- On a disposable account, choose Deactivate, confirm and check the account becomes Deactivated. Attempt sign-in and an existing session request, then Activate and confirm sign-in works.
- Cancel the confirmation dialog and confirm the account state does not change.
- Attempt to deactivate the signed-in administrator through a direct CSRF-protected POST and verify the server refuses it.
- Test an invalid desired state, missing CSRF, repeated action and filtered Users return URL.
- Review a pending organization. Confirm approval, repeated approval, stale application fingerprint and malformed fingerprint behavior. Confirm the matching pending count and status label.
- Read one admin notification and mark all as read. Verify volunteer or organization notifications remain scoped to their own account.

## Saved opportunities

- As a guest, click Save on the listing and detail. The login modal opens.
- As a volunteer, save a published opportunity. Check filled icon and count. Reload the listing, detail and Saved page. Log out and sign in again. The same saved entry remains.
- Save twice and confirm one row and count. Unsave on Saved. The card disappears without a full reload. Unsave again, then reload and confirm the empty state.
- Save a listing that later closes or becomes unpublished using a disposable test listing. Confirm it remains on Saved with Closed or Unavailable, disabled registration and working Unsave.
- Force a failed save with an invalid CSRF token or expired session. Confirm the icon and count return to their original values and a toast appears.
- Check a guest, organization and administrator cannot use the volunteer bookmark routes.

## Public search and forms

- Use View all opportunities on Home. Verify it reaches the opportunities page, where keyword and location search remain available.
- Search by date range and test an end date before the start date, invalid calendar date, overlong keyword, array-shaped query value, no matches and multiple pages. Verify field feedback, empty state, and preserved parameters on pagination.
- Open mobile filters, choose a chip and close with Escape. Confirm the chip filters only displayed cards. Reset and verify the full listing returns.
- At both widths, inspect card hierarchy, button size, horizontal overflow, detail deadline, capacity, registration action and saved card availability labels.
- For each currently implemented login, signup, organization registration, opportunity create/edit, volunteer application, attendance, hours and admin management form, submit valid input and invalid required, length, format and option values. Verify field feedback, retained input, CSRF refusal and success flash.
- After the live reference pages are supplied, extend this plan with each field and option from `docs/FEATURE_PARITY.md`. Full parity checks are pending that reference.
