# SNAP API Simulator — Design Spec

**Date:** 2026-06-29
**Project:** snap-sim (Laravel)
**Goal:** Enhance the existing API tester into a full SNAP API simulator with Postman-like features: merchant profile management, hardcoded SNAP endpoint collections with form-field params, saved custom requests, manual asymmetric/symmetric signature selection, and request preview.

---

## 1. Database

### Migration: `merchant_profiles`

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | Display name, e.g. "sya_Dev Staging" |
| base_url | string | e.g. `https://api.sandbox.fiuu.com` |
| api_version | string | e.g. `v1.0` — replaces `{version}` in endpoint paths |
| partner_id | string | Value for `X-PARTNER-ID` header |
| channel_id | string | Value for `CHANNEL-ID` header |
| client_key | string | Used in asymmetric string-to-sign: `{clientKey}|{timestamp}` |
| private_key | text | RSA private key PEM content (asymmetric signing) |
| client_secret | string | HMAC-SHA512 key (symmetric signing) |
| timestamps | | |

### Migration: `saved_requests`

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | Display name, e.g. "Create QR - Staging" |
| url | string | Full URL |
| body | json | Request body |
| signature_type | enum | `asymmetric` or `symmetric` |
| access_token | text nullable | Stored access token for symmetric signing |
| merchant_profile_id | bigint FK nullable | Optional link to a merchant profile |
| timestamps | | |

---

## 2. Hardcoded Collections Config

File: `config/snap_collections.php`

Defines four collections matching the SNAP API routes. Each endpoint has:
- `name` — display name
- `path` — relative path with `{version}` placeholder
- `service_code` — SNAP service code (null for access token)
- `default_signature_type` — `asymmetric` or `symmetric`
- `params` — array of param definitions for form-field rendering

### Param definition schema:
```php
['key' => 'dotted.path', 'label' => 'Display Label', 'type' => 'string|number', 'default' => '', 'required' => true|false]
```

Nested keys (e.g. `amount.value`) are flattened into individual inputs and assembled into nested JSON on submission.

### Collections:

**Access Token**
- Generate B2B Token — `POST /{version}/access-token/b2b` — asymmetric — service code: null

**QR (Service Codes: 47, 51, 78)**
- Generate QR — `POST /{version}/qr/qr-mpm-generate` — symmetric — SC: 47
- Query QR — `POST /{version}/qr/qr-mpm-query` — symmetric — SC: 51
- Refund QR — `POST /{version}/qr/qr-mpm-refund` — symmetric — SC: 78

**Direct Debit (Service Codes: 54, 55, 56, 58)**
- Payment H2H — `POST /{version}/debit/payment-host-to-host` — symmetric — SC: 54
- Check Status — `POST /{version}/debit/status` — symmetric — SC: 55
- Refund — `POST /{version}/debit/refund` — symmetric — SC: 58
- Unbinding — `POST /{version}/debit/unbinding` — symmetric — SC: 56

**Virtual Account (Service Codes: 26, 27)**
- Create VA — `POST /{version}/transfer-va/create-va` — symmetric — SC: 27
- Check Status VA — `POST /{version}/transfer-va/status` — symmetric — SC: 26

---

## 3. Backend

### Controllers

**`MerchantProfileController`**
- `index` — return all profiles as JSON
- `store` — create new profile
- `update` — update profile by id
- `destroy` — delete profile by id

**`SavedRequestController`**
- `index` — return all saved requests as JSON
- `store` — save a new request
- `update` — update saved request
- `destroy` — delete saved request

**`SendRequestController`** (updated)
- `index` — send the actual HTTP request. Accepts: `url`, `body`, `signature_type`, `merchant_profile_id`, `access_token` (for symmetric). Looks up merchant credentials from DB. Builds signature per type. Returns response JSON.
- `preview` — same signing logic as `index` but returns the full signed request (all headers + body) without sending. Used by the Preview tab.

### Signature Logic

**Asymmetric (RSA SHA-256):**
```
StringToSign = {clientKey}|{X-TIMESTAMP}
Signature    = Base64(RSA-SHA256-Sign(StringToSign, privateKey))
```

**Symmetric (HMAC SHA-512):**
```
BodyHash     = lowercase(hex(SHA256(minifiedBody)))
StringToSign = {METHOD}:{relativePath}:{accessToken}:{BodyHash}:{X-TIMESTAMP}
Signature    = Base64(HMAC-SHA512(StringToSign, clientSecret))
```

### Routes (api.php additions)
```
GET    /api/merchant-profiles
POST   /api/merchant-profiles
PUT    /api/merchant-profiles/{id}
DELETE /api/merchant-profiles/{id}

GET    /api/saved-requests
POST   /api/saved-requests
PUT    /api/saved-requests/{id}
DELETE /api/saved-requests/{id}

GET    /api/snap-collections        ← returns config/snap_collections.php as JSON
POST   /api/request                 ← existing, updated
POST   /api/request/preview         ← new preview endpoint
```

---

## 4. Frontend (welcome.blade.php)

Single Blade file with vanilla JS + Tailwind CSS. No build step changes needed.

### Layout

```
┌──────────────────────────────────────────────────────────────┐
│ Header: SNAP API Simulator                                    │
│ Merchant: [ sya_Dev Staging ▼ ]  [+ New]  [Edit]  [Delete]  │
├─────────────────┬────────────────────────────────────────────┤
│ SIDEBAR         │ [POST] [https://api.sandbox.../qr/...]     │
│                 │ Signature: ( ) Asymmetric  (•) Symmetric   │
│ ▶ Access Token  │ Access Token: [___________________________] │
│                 │ ─────────────────────────────────────────  │
│ ▼ QR            │ [ Body ] [ Preview ] [ Response ]          │
│   Generate      │                                            │
│   Query         │ BODY TAB (hardcoded = form fields):        │
│   Refund        │  Partner Service ID  [                ]    │
│                 │  Partner Ref No      [                ]    │
│ ▼ Direct Debit  │  Amount Value        [                ]    │
│   Payment H2H   │  Currency            [ IDR            ]    │
│   Status        │  ...                                       │
│   Refund        │                                            │
│   Unbinding     │ PREVIEW TAB:                               │
│                 │  POST https://api.sandbox.../qr-mpm-generate│
│ ▼ VA            │  X-TIMESTAMP:  2026-06-29T12:00:00+07:00   │
│   Create VA     │  X-SIGNATURE:  base64encodedvalue...       │
│   Status        │  X-PARTNER-ID: sya_Dev                     │
│                 │  CHANNEL-ID:   95221                       │
│ ── Saved ──     │  X-EXTERNAL-ID: 1751234567000              │
│  My QR Test     │  Body: { "partnerServiceId": "..." }       │
│  VA Staging     │                                            │
│ [+ Save]        │ RESPONSE TAB:                              │
│                 │  { highlighted JSON }                      │
│                 │                                            │
│                 │ [ Send ]                                    │
└─────────────────┴────────────────────────────────────────────┘
```

### Key Behaviours

- **Merchant switcher:** Dropdown at top. Switching profile auto-updates the base URL shown in the URL bar for the active endpoint.
- **Sidebar click:** Clicking a hardcoded endpoint fills URL (`base_url + api_version + path`) and switches Body tab to form-field mode with default values.
- **Signature toggle:** Radio buttons. Switching to `symmetric` shows the Access Token input field; switching to `asymmetric` hides it.
- **Body tab:** Hardcoded endpoints show form fields. Saved/custom requests show raw JSON textarea.
- **Preview tab:** Calls `POST /api/request/preview` with current state, displays all computed headers + body. Does not send the real request.
- **Send button:** Calls `POST /api/request`, displays response in Response tab. Auto-switches to Response tab on completion.
- **Save button:** Opens a small modal — enter a name, confirm. Saves current URL + body + signature type + merchant profile link to DB. Appears in sidebar under Saved.
- **Manage Profiles modal:** Create/edit/delete merchant profiles. Fields: name, base_url, api_version, partner_id, channel_id, client_key, private_key, client_secret.

### localStorage Usage

- Active merchant profile ID cached in localStorage for fast page reload.
- Last used URL and body cached per session.
- Saved requests list cached in localStorage, synced from DB on load.

---

## 5. Error Handling

- Invalid JSON in raw textarea → show inline error, block send.
- Missing required form fields → highlight field in red, block send.
- Merchant profile has no private key but asymmetric selected → show error before send.
- Merchant profile has no client secret but symmetric selected → show error before send.
- HTTP request fails (network/timeout) → show error in Response tab.
- Preview endpoint failure → show error inline in Preview tab.

---

## 6. Out of Scope

- User authentication / multi-user support
- Import/export Postman collections
- GET/PUT/PATCH/DELETE methods (all SNAP endpoints here are POST)
- Response history / request logging
