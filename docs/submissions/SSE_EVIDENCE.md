# SSE Evidence Guide

EduStock uses `/notifications/stream` as the primary notification stream and falls back to AJAX polling of `/notifications/unread-count` if `EventSource` fails.

## Browser Verification

1. Log in as any user with notifications permission.
2. Open DevTools Network tab.
3. Filter for `stream`.
4. Confirm `/notifications/stream` returns `text/event-stream`.
5. Trigger or seed an unread notification.
6. Confirm the topbar unread badge is visible and the dropdown shows the message.
7. If EventSource is blocked by the browser or environment, confirm polling calls to `/notifications/unread-count`.

## What To Screenshot

- Topbar notification bell with unread badge.
- Notification dropdown with recent messages.
- Notification center with unread/read filters.
- DevTools Network entry for `/notifications/stream`.

## Honest Status

The stream sends notification payloads with heartbeat/reconnect behavior. The frontend uses EventSource when available and automatically switches to polling on error.
