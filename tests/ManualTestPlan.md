# HelpHive Manual Test Plan

1. Duplicate registration: registering twice returns an error and one active row remains.
2. Re-registration after cancel: cancellation followed by registration reactivates the same row and resets hours.
3. Last-slot capacity: only one volunteer can claim the final slot under concurrent requests.
4. Deadline closed: registration after the deadline is rejected.
5. Draft URL by guest: `GET /opportunities/{id}` returns 404.
6. Unapproved organization publish: the opportunity remains draft and an error is shown.
7. Wrong-role URL access: a protected URL returns 403.
8. CSRF failure: a POST without the valid token returns 419.
9. Cancelled registration hour claim: claim is rejected.
10. Verify without Present: verification is rejected.
11. Reject verified hours: rejection is blocked.
12. Attendance after verification: attendance change is blocked.
13. Reports and PDF: exports contain verified rows for registered registrations only.
14. Deactivated open session: the next request logs the user out.
15. Login throttle: five failed attempts in fifteen minutes block further attempts.
16. Saved opportunities: save, reload, unsave, and verify persistence in the database.

## Administrator workflow

Use a separate volunteer account with no registrations and a second browser session for the administrator.

17. Submit an incomplete organization form or an invalid contact address. Expect validation feedback and a volunteer account with no organization.
18. Submit a valid application. Expect a pending dashboard entry and a draft when the owner attempts to publish.
19. Open the application in two admin tabs. Reject it in one. Expect one notification, a rejected badge and a lower pending count. Try approving from the old tab. Expect a stale decision error and no second notification.
20. Edit the rejected profile as its owner. Resubmit and approve from the refreshed queue. Expect one approval notification and successful publication of an owned draft with a future deadline.
21. Withdraw approval. Expect the published listing to disappear from search, saved listings and public detail. A direct registration must fail. Reapprove and verify that visibility returns.
22. Deactivate the owner and attempt approval while the owner is disabled. Expect a validation error. Reactivate the owner and verify sign-in access.
23. Replay the same activation form. Expect the account to retain the requested state. Attempt self-deactivation as admin and expect a refusal.
24. Submit an admin decision without CSRF, then submit with a volunteer session and a valid token. Expect 419 and 403 respectively. Neither request should change the application.
25. Cancel the decision dialog, then check that no POST occurred. Confirm a decision and check the submitted action, one redirect and visible feedback.
# QA regression checks

- For a future activity, POST attendance and verification with valid organizer credentials and CSRF. Neither action may change attendance or verified hours. Repeat with a cancelled registration and with another organization's registration.
- Open an opportunity edit, then register another volunteer before submitting a smaller capacity. The edit must fail if its capacity is below the current active registration count. Reverting to draft must fail once a registration exists.
- Fill a one-slot activity, then retry the same volunteer. Expect the duplicate-registration response rather than a capacity error. A different volunteer must still be blocked by capacity.
- Reject an organization application, correct only its website, and resubmit its otherwise valid profile. It must return to the pending queue.
- Sign up with a distinctive city and inspect Account Settings and the account export. Both must retain the supplied location.
- Submit a registration and confirm the activity title appears in the success card with a confirmed state. The same registration must appear in My Applications.
- Save a Remote opportunity with an uploaded image and a short description. Its Saved card must retain those fields. Withdraw the opportunity and verify private details are withheld.
- Search for a word present only in an opportunity's short description, then change a page filter that still matches. The result must stay visible.
