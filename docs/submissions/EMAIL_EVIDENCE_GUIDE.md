# Email Evidence Guide

Use this guide to capture real mail proof without exposing secrets.

## Safety Rules

- Never screenshot `.env`, SMTP settings, Gmail App Passwords, app-password setup pages, or password-manager entries.
- Use one recipient at a time.
- Do not paste mail headers that include private account details.
- Mask personal inbox addresses in final documents if required by the instructor.

## Test Mail Proof

1. Log in as Administrator.
2. Open `/admin/test-mail`.
3. Capture the browser success message.
4. Open the recipient inbox and capture the received `EduStock Mail Test` email.
5. Alternative command proof:

```bash
php artisan edustock:mail-test recipient@example.com
```

Capture only the success line and inbox email, not SMTP configuration.

## Warning And Critical Alert Proof

Run one command per proof email:

```bash
php artisan edustock:alerts:test-email recipient@example.com --type=warning
php artisan edustock:alerts:test-email recipient@example.com --type=critical
```

Capture the command success line and each received inbox message. The command validates the recipient and never prints SMTP passwords.

## Related Evidence

- Notification center should show critical in-app evidence for critical alert tests.
- Audit logs should include `alert_test_email_sent`.
- Automated tests use `Mail::fake()` and do not send real email.
