# Form Builder - Requirements Document

## 1. Project Overview

PickForm is a full-stack application that allows users to create, edit, and manage internal company forms and centralize employee data.

The application consists of:

- a React and TypeScript frontend;
- a Laravel REST API;
- a relational database;
- Laravel Sanctum authentication;
- server-side form and submission validation.

## 2. Main Objectives

- allow users to build forms visually;
- support text, number, email, select, checkbox, and radio fields;
- provide client-side and server-side validation;
- save, load, update, and validate forms through REST APIs;
- provide a real-time form preview;
- allow authorized users to manage submitted form data;
- support organization-based invitations and roles.

## 3. System Architecture

### 3.1 Frontend

- Framework: React
- Language: TypeScript
- UI library: Material UI
- API communication: Fetch API
- State management: Zustand
- Routing: React Router
- Build tool: Vite
- Tests: Vitest and Testing Library

Key features:

- form creation and editing interface;
- real-time preview;
- immediate field validation;
- field palette and form preview layout;
- registration and invitation forms;
- invitation management for organization administrators.

### 3.2 Backend

- Framework: Laravel
- Language: PHP
- API authentication: Laravel Sanctum
- Validation: Laravel validation and password rules
- Database: MySQL, PostgreSQL, or SQLite in supported environments

Main API groups:

- authentication and registration;
- invitations;
- forms;
- form fields;
- form submissions;
- authenticated user information.

Server-side validation must match the form definition and reject data that does not satisfy required fields or configured rules.

### 3.3 Database

Main entities:

- `organizations`
  - organization information;
  - subdomain and slug;
- `users`
  - name;
  - email;
  - password;
  - organization;
  - role;
  - invitation metadata;
- `invitations`
  - organization;
  - inviter;
  - invitee email;
  - role;
  - hashed token;
  - status;
  - expiration and acceptance timestamps;
- `forms`
  - organization owner;
  - name and description;
  - lifecycle metadata;
- `form_fields`
  - form;
  - label;
  - type;
  - options;
  - validation settings;
  - order;
  - required flag;
- `form_submissions`
  - form;
  - submitted data;
  - submission metadata.

## 4. Functional Requirements

| ID | Description | Priority |
|---|---|---|
| FR01 | Create a new blank form | High |
| FR02 | Add a field to a form | High |
| FR03 | Remove a field from a form | High |
| FR04 | Edit field label, type, options, and validation rules | High |
| FR05 | Reorder fields inside a form | Medium |
| FR06 | Display a live preview while editing a form | High |
| FR07 | Save a form to the database | High |
| FR08 | Load and edit an existing form | High |
| FR09 | Validate form data on the client | High |
| FR10 | Validate form data on the server | High |
| FR11 | Delete a saved form | Medium |
| FR12 | Display clear user feedback and errors | High |
| FR13 | Export a form definition to JSON | Low |
| FR14 | Import a form definition from JSON | Low |
| FR15 | Submit a completed form | High |
| FR16 | Allow administrators to view submitted records | High |
| FR17 | Allow administrators to filter submissions by form or date | Medium |
| FR18 | Allow administrators to mark submissions as reviewed | Low |
| FR19 | Register a new organization and owner | High |
| FR20 | Authenticate users with Sanctum | High |
| FR21 | Send invitations to organization members | High |
| FR22 | Allow only owners and administrators to manage invitations | High |
| FR23 | Register invited users with the organization and role stored in the invitation | High |
| FR24 | Accept an invitation only after successful registration | High |
| FR25 | Prevent reuse of accepted or expired invitation tokens | High |

## 5. Non-Functional Requirements

| Category | Description |
|---|---|
| Usability | The interface must be intuitive, responsive, and accessible to non-technical users. |
| Performance | Form rendering and validation should complete within 200 ms whenever practical. |
| Scalability | The system must support multiple organizations, users, forms, and submissions. |
| Security | Input validation, authentication, authorization, CSRF protection, and secure secret handling are required. |
| Compatibility | Support current versions of Chrome, Firefox, Safari, and Edge. |
| Extensibility | The system must support additional field types and validation rules. |
| Maintainability | Use clear code structures, modular components, and consistent naming conventions. |
| Reliability | Registration and invitation acceptance must use transactions where partial writes could leave inconsistent data. |
| Logging | Sensitive fields, including passwords and invitation tokens, must not be written in clear text to application logs. |

## 6. UX/UI Design

### Layout

- left sidebar with available field types;
- main area with a live preview;
- top toolbar with form name and actions;
- field settings panel for labels, required status, validation rules, and options.

### Admin Dashboard

- route: `/admin`;
- view all submitted forms;
- filter by form name, submission date, or user;
- mark submissions as reviewed or pending;
- access detailed submission data;
- show notifications for submissions received since the previous login.

### Visual Style

- minimalist Material UI design;
- neutral light palette with gray and blue tones;
- real-time feedback through snackbar or toast notifications.

## 7. User Flows

### Form Creation Flow

1. The user opens the form builder.
2. The user adds a field.
3. The user configures label, type, options, and validation rules.
4. The user reviews the live preview.
5. The user saves the form.
6. The API validates and stores the form definition.
7. The user can reopen, edit, or delete the form.

### Form Submission Flow

1. A recipient opens the published form.
2. The frontend validates the entered data.
3. The frontend sends the submission to the API.
4. The backend validates the data against the form definition.
5. A valid submission is stored.
6. Administrators can review the submission.

### Invitation Flow

1. An owner or administrator sends an invitation.
2. The backend generates a 64-character random token.
3. The backend stores only the SHA-256 hash of the token.
4. The token expires after seven days.
5. The frontend extracts the token from the URL fragment.
6. The frontend removes the fragment from the browser address before displaying the registration form.
7. The user enters the required registration data.
8. The backend validates the token, status, expiration, email, organization, and role.
9. The backend creates the user and marks the invitation as accepted in one transaction.

### Administrator Flow

1. The administrator logs into the system.
2. The administrator opens the admin dashboard.
3. The administrator reviews submissions.
4. The administrator filters submissions by form or date.
5. The administrator marks records as reviewed or exports them when supported.

## 8. Invitation Security Requirements

- invitation tokens must be generated with sufficient randomness;
- only the token hash must be persisted;
- tokens must expire after seven days;
- the opening of a registration link must not consume the invitation;
- the invitation must be accepted only after successful registration;
- accepted, revoked, expired, or already used invitations must be rejected;
- organization and role must come from the invitation, not from arbitrary registration input;
- invitee email must match the invitation email;
- concurrent registration attempts must not create duplicate use;
- passwords must satisfy the configured Laravel password policy;
- invitation and registration endpoints must preserve rate limiting.

For a detailed security analysis, see [Invitation Registration: Problems and Solutions](invitation-registration-security.md).

## 9. Logging Security

The backend must:

- centralize redaction of password and invitation-token values;
- recursively redact sensitive keys;
- redact sensitive values embedded in text and query strings;
- remove personal data from unnecessary registration log contexts;
- avoid logging complete request payloads;
- configure environment-specific log levels and retention;
- review reverse proxy, APM, and monitoring logs.

Implementation details and verification instructions are documented in [Protection of Sensitive Data in Logs](logging-security.md).

## 10. Technical Requirements

- frontend: React, TypeScript, Vite, Material UI;
- backend: Laravel 12, PHP 8.2 or later;
- API authentication: Laravel Sanctum;
- database: MySQL or PostgreSQL for production;
- development environment: Laravel and Vite local services or Docker;
- version control: Git;
- frontend tests: Vitest;
- backend tests: PHPUnit through Laravel test support.

## 11. Future Extensions

- drag-and-drop field reordering;
- reusable form templates;
- PDF or HTML export of completed forms;
- webhooks and email notifications;
- analytics for form usage and completion;
- role-based administration beyond the owner/admin/user model;
- organization-level invitation and account administration.

## 12. Success Metrics

- average form creation time below three minutes;
- form validation time below 200 ms;
- no critical security defects in production;
- tests covering core validation, saving, loading, submissions, and invitations;
- administrators can view new submissions promptly after page load;
- expired or accepted invitation tokens cannot create another account;
- sensitive values do not appear in application log output.

## 13. Final Notes

This document defines the baseline requirements for the Form Builder application.

Future updates or scope changes must be recorded in a changelog or dedicated requirements update and reviewed before implementation.
