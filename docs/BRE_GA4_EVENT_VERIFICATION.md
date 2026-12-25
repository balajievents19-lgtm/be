# Balaji Royal Events — GA4 event verification

**Date:** 25 December 2026  
**Measurement ID:** `G-Z7BBNY3S93`  
**Live commit verified:** `f1b6ab234eca9316d6d885f02e51888a41a84548`  
**GA4 DebugView / Realtime / Key events admin:** not opened (no property access)

## Event flow

1. Visitor submits homepage, contact, service, package, or share-story enquiry.
2. Laravel validates honeypot, 10-digit mobile, throttling, and other existing rules.
3. On success, `ContactController::store` saves the enquiry and returns HTTP 201 with `data.id`.
4. The form shows the existing success message.
5. `trackGenerateLead` runs only with that saved id.
6. GA4 receives `generate_lead` with `form_type`, `page_path`, and optional `service_category`.
7. The same enquiry id is ignored on retry, double submit, or later SPA navigation in the same tab session.

Failed validation, 422 responses, rejected requests, button clicks, and `form_start` do not send `generate_lead`.

## Safe parameters

Allowed:

- `form_type`: `slider`, `contact_page`, `service_inquiry`, `package_inquiry`, `share_story`
- `page_path`: path only, query and hash stripped
- `service_category`: optional, letters/numbers/spaces/`&/_-`, no `@`

Blocked from the GA4 payload:

- customer name
- mobile number
- email address
- message or story text
- enquiry id (used only for local dedupe)

## Test evidence

| Check | Result |
|---|---|
| Unit: sanitize keeps only safe params | pass |
| Unit: missing lead id rejected | pass |
| Unit: same id sends once | pass |
| Live Playwright mocked 201: exactly one `generate_lead`, `form_type=contact_page`, `page_path=/contact`, no PII | pass, desktop and mobile |
| Live Playwright mocked 422: zero `generate_lead` | pass, desktop and mobile |
| Live Playwright: `phone_click` and `whatsapp_click` still fire | pass, desktop and mobile |
| Live contact page: `window.__balajiGaMeasurementId` is `G-Z7BBNY3S93` and `gtag` is a function | confirmed in browser |
| Real production enquiry | not submitted |

Playwright intercepted `POST /api/contact`. No production CRM row was created.

## Historical GA4 counts

The supplied counts (`generate_lead` 0, key events 0) match a period when guest enquiry was gated and no successful live submit had been confirmed. This cycle verified the browser event path. It did not re-read the GA4 reports UI.

## Google-side actions still required

These were **not** completed.

1. Open GA4 property **BALAJI ROYAL EVENTS**.
2. Go to **Admin → Data display → Events**.
3. If `generate_lead` is listed, turn on **Mark as key event**.
4. If it is not listed yet, go to **Admin → Data display → Key events → New key event** and enter `generate_lead`.
5. Open **Admin → Data display → DebugView**.
6. Enable debug with the Google Analytics Debugger extension, or load a public page with GA debug enabled.
7. Submit one owner-approved labelled test enquiry, then confirm exactly one `generate_lead` with no personal parameters.
8. Open **Reports → Realtime** after that designated test and confirm the event.
9. Keep `phone_click` and `whatsapp_click` as they are currently configured. Mark them as key events only if that matches the existing conversion plan.

Until those steps are done, do not treat Key Event configuration as complete.
