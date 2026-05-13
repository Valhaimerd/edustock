# Security Deployment Checklist

Use this checklist before publishing a production or defense-hosted EduStock instance.

## Environment

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL` set to the HTTPS URL
- `.env` not committed or exposed
- Gmail App Password stored only in `.env`
- PostgreSQL credentials stored only in `.env`

## HTTPS And Cookies

- HTTPS certificate installed and valid.
- HTTP redirects to HTTPS.
- `SESSION_SECURE_COOKIE=true` under HTTPS.
- HSTS verified after HTTPS deployment.

## Headers

EduStock sends these headers through middleware:

- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy` for camera, microphone, and geolocation denial
- Basic `Content-Security-Policy`
- `Strict-Transport-Security` only on secure HTTPS requests

## Application Controls

- CSRF protection enabled on web forms.
- Passwords hashed by Laravel.
- Role and permission middleware protects admin modules.
- Rate limiting applied to authenticated web routes.
- Audit logs redact passwords, tokens, OTPs, and mail secrets.
- MFA enforcement can be enabled globally in settings.

## Verification

Run:

```bash
php artisan optimize:clear
php artisan route:list
php artisan test
npm run build
```

Then verify headers in the browser DevTools Network panel on the deployed HTTPS URL.
