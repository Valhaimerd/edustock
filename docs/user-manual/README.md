# EduStock User Manual Finalization

The final user manual PDF must be produced after real screenshots are captured from the running EduStock application.

Current status: pending human screenshot capture.

Do not add screenshots of `.env`, SMTP settings, Gmail App Passwords, OTP values, database passwords, private inbox settings, or deployment secrets.

## Final Output

Expected final artifact:

```text
docs/user-manual.pdf
```

## Recommended Workflow

1. Run the app with seeded demo data.
2. Capture the screens listed in `docs/submissions/SCREENSHOT_CHECKLIST.md`.
3. Store source screenshots under `screenshots/` and organized copies under `docs/screenshots/`.
4. Build the manual using the role-based sections in `USER_MANUAL_FINALIZATION_CHECKLIST.md`.
5. Export to `docs/user-manual.pdf`.
6. Re-open the PDF and verify no secrets or private mail settings are visible.

