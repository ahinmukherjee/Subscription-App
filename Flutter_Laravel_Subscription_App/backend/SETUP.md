# Subscription App — Backend Setup Guide

Laravel 13 · Sanctum 4 · PHP 8.4 · MySQL 8.0

---

## 1. Prerequisites

| Tool | Version | How to verify |
|------|---------|---------------|
| PHP  | ≥ 8.3   | `php -v`      |
| Composer | latest | `composer -V` |
| MySQL | 8.0   | `mysql --version` |

---

## 2. Database

Create the database in MySQL (only once):

```sql
CREATE DATABASE subscription_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

The `.env` already contains:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_app
DB_USERNAME=root
DB_PASSWORD="Strong@2026/78H"
```

---

## 3. Install dependencies

```bash
cd backend
composer install
```

---

## 4. Run migrations

> **Never run `migrate:fresh` or `db:wipe`** — those delete all data.

```bash
php artisan migrate
```

This will apply any pending migrations including `add_phone_to_users_table`.

Check migration status:

```bash
php artisan migrate:status
```

---

## 5. Seed plans

```bash
php artisan db:seed
```

Seeds 3 default plans: Basic (₹99/30d), Pro (₹199/30d), Annual (₹1499/365d).

---

## 6. Start the development server

```bash
php artisan serve
```

API is available at `http://localhost:8000/api/`

---

## 7. SMS Configuration (Fast2SMS)

OTPs are **generated and stored** regardless of SMS configuration.  
Without SMS config, the OTP is logged to `storage/logs/laravel.log` — useful for development.

### To enable real SMS delivery:

1. Register at https://www.fast2sms.com
2. Go to **Dev API → API Key** and copy your key
3. Add to `.env`:

```
FAST2SMS_API_KEY=your_actual_api_key_here
FAST2SMS_SENDER_ID=FSTSMS
```

4. Clear config cache:

```bash
php artisan config:clear
```

---

## 8. Payment Gateway Configuration (Razorpay)

Payments require Razorpay credentials. Without them the payment endpoints
return HTTP 503 with a clear error message.

### To enable payments:

1. Create an account at https://razorpay.com
2. Go to **Settings → API Keys → Generate Test Key**
3. Add to `.env`:

```
RAZORPAY_KEY_ID=rzp_test_xxxxxxxxxxxx
RAZORPAY_KEY_SECRET=your_secret_here
```

4. Clear config cache:

```bash
php artisan config:clear
```

---

## 9. Admin Access

Admin users are identified by their numeric user ID in `.env`:

```
APP_ADMIN_IDS=1
```

After registering via OTP (creating user ID 1), set this value and restart the server.
Admin routes are under `/api/admin/` and require a valid Sanctum token + admin status.

---

## 10. API Endpoints Reference

### Public (no auth required)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/api/auth/status` | Health check |
| POST | `/api/auth/request-otp` | Request OTP |
| POST | `/api/auth/verify-otp` | Verify OTP → returns token |
| GET | `/api/plans` | List active plans |
| GET | `/api/plans/{id}` | Plan detail |

### Authenticated (Bearer token required)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/api/auth/me` | Current user profile |
| POST | `/api/auth/logout` | Revoke current token |
| GET | `/api/subscriptions` | List my subscriptions |
| GET | `/api/subscriptions/active` | Current active subscription |
| POST | `/api/subscriptions` | Create pending subscription |
| POST | `/api/subscriptions/{id}/cancel` | Cancel subscription |
| GET | `/api/payments` | Payment history |
| POST | `/api/payments/create-order` | Create Razorpay order |
| POST | `/api/payments/verify` | Verify payment signature |
| POST | `/api/device-tokens` | Register push token |
| DELETE | `/api/device-tokens` | Remove push token |
| GET | `/api/notifications` | List notifications |
| GET | `/api/notifications/unread-count` | Unread count |
| POST | `/api/notifications/{id}/read` | Mark one as read |
| POST | `/api/notifications/mark-all-read` | Mark all as read |

### Admin (Bearer token + APP_ADMIN_IDS membership)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/api/admin/stats` | Dashboard stats |
| GET | `/api/admin/users` | All users |
| GET | `/api/admin/subscriptions` | All subscriptions |
| GET | `/api/admin/payments` | All payments |
| POST | `/api/admin/notifications/broadcast` | Send to all users |
| POST | `/api/admin/plans` | Create plan |
| PUT | `/api/admin/plans/{id}` | Update plan |
| DELETE | `/api/admin/plans/{id}` | Deactivate plan |

---

## 11. Example Request / Response

### Request OTP

```
POST /api/auth/request-otp
Content-Type: application/json

{ "phone": "9876543210" }
```

```json
{ "success": true, "message": "OTP generated and stored. SMS delivery is not configured yet." }
```

### Verify OTP

```
POST /api/auth/verify-otp
Content-Type: application/json

{ "phone": "9876543210", "otp": "123456" }
```

```json
{
  "success": true,
  "message": "OTP verified successfully.",
  "data": {
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer",
    "user": { "id": 1, "name": "User_AbCdEfGh", "phone": "9876543210", "email": null }
  }
}
```

### Access protected endpoint

```
GET /api/auth/me
Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxx
```

### Create subscription

```
POST /api/subscriptions
Authorization: Bearer 1|xxxx
Content-Type: application/json

{ "plan_id": 1 }
```

### Dev — find OTP in logs (when SMS not configured)

```bash
# PowerShell
Select-String -Path storage/logs/laravel.log -Pattern "\[SMS-DEV\]"
```

---

## 12. Security Notes

- OTP hashes are stored using `Hash::make()` (bcrypt) — real OTPs are never stored.
- OTPs expire in 5 minutes and are marked used after verification (no reuse).
- Rate limiting: 3 OTP requests per phone per 10 min; 10 verify attempts per 15 min.
- Payment signatures are verified with HMAC-SHA256 before activating any subscription.
- No card data is ever stored — only Razorpay's order/payment IDs.
- Admin access is gated by `APP_ADMIN_IDS` — not by a separate password field.
- `.env` is in `.gitignore` — never commit real secrets.
