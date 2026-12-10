# Protection of Sensitive Data in Logs

Date: December 9, 2026

## Objective

This document describes the work performed in this chat to protect sensitive information in Laravel logs.

The objective was to address the logging item in the final verification section of [Invitation Registration: Problems and Solutions](invitation-registration-security.md):

> Preserve rate limiting on the registration endpoint and ensure that tokens are not written to logs, including request-body logs.

The `POST /api/register-invitation` endpoint was already protected with `throttle:5,1`. This work adds centralized log redaction and an automated processor test.

## Initial State

Before the changes:

- `POST /api/register-invitation` was protected with `throttle:5,1`;
- the invitation token was included in the payload sent by the frontend;
- there was no centralized Laravel/Monolog processor that automatically removed tokens, passwords, or other sensitive data from logs;
- `RegistrationService` included the email address in the context of a registration error.

Runtime test execution was not possible during this chat because the command required an authorization that was denied.

## Changes Implemented

### 1. Centralized Processor

The [SensitiveDataProcessor.php](../backend/app/Logging/SensitiveDataProcessor.php) class was added.

The processor implements `Monolog\Processor\ProcessorInterface` and receives each `Monolog\LogRecord` before it is written.

The processor returns a modified record containing:

- a redacted message;
- a recursively redacted context.

Protection applies both to fields stored in the context and to sensitive values embedded in free-text messages.

### 2. Protected Keys

The processor considers the following keys sensitive:

- `token`;
- `password`;
- `password_confirmation`;
- `authorization`;
- `cookie`;
- `set-cookie`;
- `api_key`;
- `secret`.

When a key is considered sensitive, its value is replaced with:

```text
[REDACTED]
```

Key matching is case-insensitive. Values with keys such as `Password`, `PASSWORD`, or `Token` are therefore also protected.

Redaction is recursive. A sensitive key inside a nested array or object is removed even if it is not at the top level.

### 3. Message and URL Redaction

The processor also sanitizes sensitive values embedded in text.

It protects query-string parameters such as:

```text
?token=invitation-token
&password=user-password
```

by converting them to:

```text
?token=[REDACTED]
&password=[REDACTED]
```

It also protects common textual assignments:

```text
password=secret
token: "secret"
{"token":"secret"}
```

This is useful if a message accidentally contains JSON or a URL in addition to structured context data.

### 4. Laravel Logger Integration

The [RedactSensitiveData.php](../backend/app/Logging/RedactSensitiveData.php) class was added.

This class is a Laravel `tap`: while the logger is being created, it adds `SensitiveDataProcessor` to the Monolog processor list.

The tap was configured for:

- `stack`;
- `single`;
- `daily`.

The configuration is in [logging.php](../backend/config/logging.php).

As a result, records handled by one of these channels pass through redaction before being written to disk.

If the project adds Slack, Papertrail, Syslog, or any other channel in the future, the same tap should be considered for those channels or the protection should be applied at a lower, shared logger level.

### 5. Reduction of Personal Data in Registration Logs

The email address was removed from the explicit error context in [RegistrationService.php](../backend/app/Services/RegistrationService.php):

```php
Log::error('Registration failed', [
    'error' => $e->getMessage(),
]);
```

The previous log also contained:

```php
'email' => $data['email'] ?? 'unknown',
```

That personal data is no longer written as part of the registration error context.

Manual logging statements such as:

```php
Log::info(json_encode($request->all()));
```

or:

```php
Log::info('Request', $request->all());
```

should also be avoided. Although the centralized processor protects known keys, logging the complete payload unnecessarily increases the amount of sensitive data sent to the logger.

### 6. Unit Test

The [SensitiveDataProcessorTest.php](../backend/tests/Unit/SensitiveDataProcessorTest.php) test was added.

The test verifies four behaviors:

1. a token in a query string is replaced in the message;
2. a `token` key is replaced in the context;
3. a `password` key is replaced in the context;
4. a nested `password_confirmation` key is replaced recursively.

The main test record is:

```php
$record = new LogRecord(
    new \DateTimeImmutable(),
    'test',
    Level::Error,
    'Request failed for https://example.test/signup?token=plain-token',
    [
        'token' => 'plain-token',
        'password' => 'plain-password',
        'nested' => [
            'password_confirmation' => 'plain-confirmation',
        ],
    ],
);
```

The processor returns the modified record, and the test verifies that the original values are not present.

## Verification Instructions

Before running verification, clear the configuration cache:

```bash
cd /Users/Stefano/projects/my-projects/form-builder/backend
php artisan config:clear
```

Run the dedicated test:

```bash
php artisan test tests/Unit/SensitiveDataProcessorTest.php
```

Run the existing invitation tests:

```bash
php artisan test tests/Feature/InvitationsTest.php
```

In an isolated local environment, the log file can be checked manually after performing a test registration:

```bash
grep -R "G7#mK2!pQ9\$vL4@" storage/logs/laravel.log || true
grep -R "invitation-token" storage/logs/laravel.log || true
```

Do not delete or modify log files manually in production.

For a more complete verification, add or run a test that deliberately triggers a registration error and then checks:

```php
$log = file_get_contents(storage_path('logs/laravel.log'));

$this->assertStringNotContainsString('G7#mK2!pQ9$vL4@', $log);
$this->assertStringNotContainsString('valid-invitation-token', $log);
```

## Recommended Environment Configuration

Configure production as follows:

```dotenv
APP_DEBUG=false
LOG_CHANNEL=stack
LOG_LEVEL=error
```

Higher log levels such as `warning` or `error` reduce the amount of recorded data compared with `debug`.

Additional recommendations:

- enable HTTPS;
- exclude passwords and tokens from reverse-proxy logs;
- configure HTTPS for the deployed Vite and API services;
- ensure APM and external monitoring tools do not record complete bodies or URLs;
- limit log retention;
- restrict access to `storage/logs`;
- avoid `dd()`, `dump()`, and `var_dump()` with request or user-payload objects;
- do not use debug logging for complete requests and responses;
- rotate logs periodically.

## Limitations

The solution protects Laravel and Monolog records after the processor is initialized.

It does not by itself protect against:

- web-server logs;
- reverse-proxy logs;
- APM logs;
- external monitoring tools;
- middleware or packages with a separate logger;
- manual payload dumps;
- logging performed before processor initialization.

Redaction relies on known keys and known patterns. New sensitive names must be added whenever the system introduces new types of secrets.

## Remaining Verification Work

- run the new unit test;
- run the invitation feature tests;
- verify the actual contents of `storage/logs/laravel.log`;
- inspect reverse-proxy logs;
- inspect APM and monitoring data;
- add tests for passwords, tokens, and cookies;
- add the tap to any future external channels;
- verify that exceptions do not serialize sensitive values in stack traces or response bodies.

## Expected Result

The expected result is that invitation tokens and passwords never appear as real values in Laravel logs.

A safely represented record can appear as:

```text
password=[REDACTED]
token=[REDACTED]
password_confirmation=[REDACTED]
```

This behavior does not eliminate the risk of sensitive-data logging through external systems or unconfigured loggers. It should therefore be completed with a review of web-server, proxy, APM, and monitoring logs.
