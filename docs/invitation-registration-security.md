# Invitation and Registration Security

Last updated: December 16, 2026

## Registration Flow

1. An administrator or owner sends an invitation to a member's email address.
2. The backend generates a random token and stores only its SHA-256 hash.
3. The email contains a signup URL with the invitee email in the query string and the token in the URL fragment.
4. The frontend reads the token from the fragment and removes the fragment from the browser address.
5. The frontend submits the token and registration data to `POST /api/register-invitation` over HTTPS.
6. The backend validates the invitation and, inside a database transaction with row locking, creates the user and marks the invitation as accepted.

Opening the signup link does not consume the invitation. The invitation is accepted only after registration succeeds.

## Current Implementation

### Invitation Sending

`SendInvitationsService` generates the token, stores its SHA-256 hash, sets a seven-day expiry, and queues `InvitationMail`.

The invitation link uses this format:

```text
https://frontend.example/signup?email=member%40example.com#token=<token>
```

The organization and role come from the invitation record. The registration endpoint does not accept organization or role values from the client.

### Token Validation

The backend looks up the SHA-256 hash of the submitted token and verifies that:

- the invitation exists;
- its status is `pending`;
- it has not expired;
- the submitted email matches the invited email, ignoring letter case.

The registration transaction uses `lockForUpdate()` before creating the user and changing the invitation status. This prevents concurrent registration requests from accepting the same invitation twice.

## Security Decisions

### Token in the URL

The invitation link places the token in the URL fragment rather than the query string or path.

The browser does not send URL fragments in HTTP requests or include them in the `Referer` header. The frontend removes the fragment with `history.replaceState()` before rendering the registration form.

Limitations remain: JavaScript executing in the page can read the fragment. XSS, third-party scripts, browser extensions, or a compromised device can expose it. Anyone who obtains the email link can still attempt to use it.

### Token Storage

The application stores only `SHA-256(token)`, never the plain token. A stored hash cannot be used directly as a database credential. Tokens expire after seven days.

### One-Time Acceptance

The backend accepts only `pending` invitations and derives the organization and role from the invitation. Email, organization, role, and role assignment cannot be overridden by arbitrary registration input.

The user and invitation update are committed in the same database transaction.

### Invitation Listings

Invitation API responses must not expose the token field. `InvitationsTest` verifies that invitation listings omit the `token` column.

For new API fields, a dedicated Laravel resource or response DTO is preferred so sensitive internal fields cannot leak accidentally.

## Terms Acceptance

The frontend registration flow collects `accepted_terms`, and the invitation registration endpoint requires `accepted_terms` to be `true`.

If the product later distinguishes account types or terms versions, replace the boolean with a versioned terms identifier rather than silently changing the accepted-terms contract.

## Sensitive Data in Logs

The backend includes a central Monolog processor that redacts:

- sensitive keys such as `token`, `password`, `password_confirmation`, `authorization`, `cookie`, `api_key`, and `secret`;
- sensitive query-string parameters;
- common sensitive assignments embedded in text and JSON.

The processor is registered for the `stack`, `single`, and `daily` channels. See [Protection of Sensitive Data in Logs](logging-security.md).

Application code should not log complete request payloads, for example:

```php
Log::info(json_encode($request->all()));
Log::info('Request', $request->all());
```

Central redaction does not make unnecessary logging of personal or sensitive data safe.

## Rate Limiting and Transport

Public endpoints are rate limited:

- `POST /api/register`: 5 requests per minute;
- `POST /api/register-invitation`: 5 requests per minute;
- `POST /api/login`: 5 requests per minute;
- `POST /api/request-new-magic-link`: 3 requests per minute.

Production deployments must use HTTPS for both frontend and API. `APP_URL`, `VITE_BACKEND_URL`, and `APP_FRONTEND_URL` must use the correct deployed URLs.

When TLS terminates at a reverse proxy, configure `TRUSTED_PROXIES` with the exact proxy addresses. HTTP-to-HTTPS redirects and HSTS must be enforced at the proxy/server layer as well as the application layer.

## Verification Status

As of December 16, 2026:

- backend `InvitationsTest` coverage passes;
- frontend `InvitationRegistrationFlow.test.tsx` passes;
- the full backend suite passes 65 tests with 180 assertions;
- the full frontend suite passes 74 tests across 17 test files.

Covered behaviors include:

- sending mail and creating invitations;
- invitation permissions;
- invitation listing without token exposure;
- valid, unknown, accepted, and expired tokens;
- signed-link opening without consuming an invitation;
- registration with valid, wrong-email, and invalid-token data;
- invitation acceptance after successful registration;
- one-time invitation status updates.

## Remaining Operational Checks

- review web-server and reverse-proxy logs for URLs and request data;
- review APM and monitoring retention and body-capture settings;
- verify the deployed CSP against `VITE_BACKEND_URL`;
- verify `APP_FRONTEND_URL` is generated correctly for each environment;
- test concurrent registration attempts against the same invitation;
- verify that an existing email address is reported consistently and safely.
