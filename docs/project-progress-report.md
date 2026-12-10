# Project Progress Report

Date: December 10, 2026

## 1. Project overview

Form Builder is a full-stack application for creating dynamic forms, collecting submissions, and managing organization users.

The current architecture uses:
- React, TypeScript, MUI, Zustand, and React Router in `frontend/`;
- Laravel and PHP in `backend/`;
- a relational database for users, organizations, invitations, forms, fields, and submissions;
- Sanctum authentication and organization/role authorization.

The application now has several complete vertical slices. Authentication, form CRUD, form-field editing, invitation delivery, submission collection, tenant isolation, logging redaction, and security headers are implemented to varying degrees.

---

## 2. Implemented functionality

### 2.1 Project foundation
- The repository contains separate frontend and Laravel backend applications.
- Laravel API routes use authentication and active-user middleware for protected resources.
- Policies and tenant checks restrict forms and submission data by organization.
- Shared frontend stores exist for authentication, invitations, form building, form lists, and submissions.

### 2.2 Authentication and registration
The backend includes registration, login, logout, magic-link verification, password rules, active-user checks, and authenticated-user lookup.

Relevant areas:
- `backend/app/Http/Controllers/AuthController.php`
- `backend/app/Services/LoginService.php`
- `backend/app/Services/RegistrationService.php`
- `backend/app/Services/VerifyUserService.php`
- `backend/routes/api.php`

The frontend includes registration and login routes, authentication state, and protected navigation.

### 2.3 Invitation workflow
The invitation implementation now includes:
- sending invitations for an organization;
- assigning `admin` or `user` roles;
- generating a random token;
- storing only the SHA-256 hash of the token;
- seven-day expiration;
- a frontend signup link using a URL fragment;
- one-time registration acceptance in a database transaction;
- organization and invited-role assignment;
- invitation listing without exposing token values;
- redirecting a signed link without accepting the invitation.

The route and controller coverage for invitations is substantially improved. Sending, listing, token lookup, expiration, signed-link behavior, and accepted-state handling pass their targeted tests.

### 2.4 Form management
The application includes form list, create, retrieve, update, and delete flows.

Relevant backend areas:
- `backend/app/Http/Controllers/FormController.php`
- `backend/app/Http/Controllers/FormListController.php`
- `backend/app/Models/Form.php`
- `backend/app/Models/FormField.php`
- `backend/routes/api.php`

The frontend includes form builder components, field stores, form list actions, form preview, editing, and saving utilities.

### 2.5 Form fields and builder
The frontend contains a builder UI with a field sidebar, drop zone, preview, validation panel, and builder state.

The form-field model and stores now support practical field editing and form updates. Field metadata should still be checked against the requirements during final QA, especially options and advanced validation rules.

### 2.6 Submissions
The submission workflow has both backend and frontend coverage:
- authenticated form submission;
- organization-isolation checks;
- submission persistence in `FormSubmission`;
- organization-wide submission listing;
- form-specific submission listing;
- submission deletion by authorized users;
- frontend store handling for submit, validation, success, and error states.

Relevant areas:
- `backend/app/Http/Controllers/FormEntryController.php`
- `backend/app/Http/Controllers/FormEntriesController.php`
- `backend/app/Models/FormSubmission.php`
- `backend/app/Policies/FormPolicy.php`
- `frontend/src/stores/useEntriesStore.ts`

### 2.7 Security and logging
Security work now includes:
- a restrictive Content-Security-Policy;
- `X-Content-Type-Options: nosniff`;
- `Referrer-Policy: strict-origin-when-cross-origin`;
- HSTS on HTTPS requests;
- HTTP-to-HTTPS redirection in production;
- rate limiting on registration and login endpoints;
- centralized Monolog redaction for sensitive keys and textual values;
- removal of email context from registration error logging.

The security details are documented in:
- [Invitation and Registration Security](invitation-registration-security.md)
- [Sensitive Data Protection in Logs](logging-security.md)

---

## 3. Current known issues

### 3.1 Invitation registration tests are not fully green

Targeted execution of `InvitationsTest.php` found 12 passing tests and 5 failing tests.

The failures occur after the new `accepted_terms` validation was added to `RegisterController::registerInvitation()`: multiple tests send registration payloads without `accepted_terms`, so Laravel returns `422 The accepted terms field is required` before invitation token, email, and expiration checks run.

Required follow-up:
1. Decide whether accepting terms is mandatory for invited registrations.
2. If mandatory, update all backend tests and frontend API payload behavior consistently.
3. If optional, remove it from the invitation endpoint instead of requiring it only from selected clients.
4. Re-run the complete invitation suite.

The accepted-terms field remains mandatory in the frontend and is included in its invitation payload. Therefore the mismatch is primarily between the endpoint contract and current backend test payloads, plus the need to confirm product requirements.

### 3.2 Security-header tests are not fully green

Targeted execution of `SecurityHeadersTest.php` found 1 passing test and 2 failures:
- HTTPS/HSTS behavior does not pass the test that sends `HTTPS=on`;
- production HTTP-to-HTTPS behavior redirects to the test server host instead of the expected `https://localhost` URL.

The middleware applies CSP and other fixed headers, but environment, trusted-host, and redirect behavior need to be finalized and tested.

### 3.3 Frontend targeted verification has failures

The targeted frontend run passed:
- invitation registration flow;
- registration form component.

It found:
- one failing `useEntriesStore` validation-error assertion;
- one empty `useSubmissionsStore.test.ts` suite with no tests.

The entries-store result currently returns a generic validation message where the test expects field-specific backend messages. This contract must be aligned before the submission tests can be considered stable.

### 3.4 Frontend test stability

The repository has broad Vitest coverage, but no full frontend suite was run for this report. Targeted runs and the existing test environment should be checked for resource use and suite stability in CI.

### 3.5 Builder contract and UX

The builder is functionally implemented but should receive a final QA pass:
- verify every field property in the frontend and API are aligned;
- verify options and advanced validation metadata;
- verify save/update behavior after repeated edits;
- verify drag-and-drop and empty-state behavior;
- verify mobile and keyboard use.

### 3.6 Admin dashboard polish

Submission tables, filtering stores, and organization isolation are present, but the dashboard still needs a final product-level pass for:
- review status;
- date/form filtering;
- clear empty/loading/error states;
- consistent role-based actions.

---

## 4. Verification performed

### Backend targeted verification

Commands:

```bash
cd backend
php artisan test \
  tests/Feature/InvitationsTest.php \
  tests/Feature/SubmitFormEntryTest.php \
  tests/Feature/SecurityHeadersTest.php \
  tests/Unit/SensitiveDataProcessorTest.php
```

Result:
- 22 tests passed;
- 7 tests failed.

Breakdown:
- `InvitationsTest`: 12 passed, 5 failed;
- `SubmitFormEntryTest`: 9 passed;
- `SecurityHeadersTest`: 1 passed, 2 failed;
- `SensitiveDataProcessorTest`: 1 passed.

The submission suite confirms authentication, organization isolation, successful persistence, and submission-list authorization.

### Frontend targeted verification

Command:

```bash
cd frontend
npm test -- --run \
  src/tests/routes/InvitationRegistrationFlow.test.tsx \
  src/tests/routes/RegistrationForm.test.tsx \
  src/tests/stores/useEntriesStore.test.ts \
  src/tests/stores/useSubmissionsStore.test.ts
```

Result:
- invitation registration flow passed;
- registration form tests passed;
- one entries-store test failed because backend validation-error formatting differed;
- `useSubmissionsStore.test.ts` contained no test suite.

### Git state

The worktree contains ongoing feature and documentation changes, including invitation, security, submission, and registration work. Documentation and test status in this report reflect the state observed on December 10, 2026 and should be reviewed again after stability fixes.

---

## 5. Recommended roadmap

### Sprint 1 - Stabilize the current contracts
- Resolve the invitation `accepted_terms` contract and update backend tests.
- Fix the security-header environment and redirect failures.
- Align frontend validation-error formatting with backend responses.
- Replace or remove empty test suites.
- Run the relevant backend and frontend suites until green.

### Sprint 2 - Complete form builder QA
- Verify and document the complete field schema.
- Verify create, edit, reorder, delete, preview, save, and reload flows.
- Ensure backend and frontend validation rules use the same contract.
- Add focused edge-case tests for field metadata and malformed submissions.

### Sprint 3 - Finish submission management
- Improve submission table filters and loading/error states.
- Add reviewed/pending status only if it is included in the final requirements.
- Verify every submission action against role and tenant policies.
- Add end-to-end coverage for submit, view, and delete.

### Sprint 4 - Security and production readiness
- Verify CSP in the deployed frontend.
- Finalize HTTPS, HSTS, proxy, and trusted-proxy configuration.
- Validate log redaction against real Laravel log output and external monitoring.
- Check rate limits, password reset/verification flows, and account status behavior.

### Sprint 5 - UX and final QA
- Improve accessibility and keyboard support.
- Review responsive behavior.
- Perform a complete demo workflow:
  1. owner creates an organization and form;
  2. owner invites a member;
  3. member registers through the invitation;
  4. form receives a submission;
  5. authorized users view and delete submissions.
- Document deployment and test procedures.

---

## 6. Immediate priorities

1. Make invitation tests and the accepted-terms contract consistent.
2. Fix the security-header test failures.
3. Align frontend and backend submission validation errors.
4. Re-run all relevant feature and store tests.
5. Perform a final form-builder and submission end-to-end QA pass.

---

## 7. Conclusion

The project has moved beyond a prototype: authentication, invitations, form CRUD, dynamic submission collection, tenant isolation, and security controls are implemented. The remaining work is primarily stabilization and contract alignment rather than starting from a missing foundation.

The highest-risk areas are the invitation endpoint/test mismatch and security environment behavior. Once those are green, the team should focus on builder contract QA and the submission dashboard before product release.
