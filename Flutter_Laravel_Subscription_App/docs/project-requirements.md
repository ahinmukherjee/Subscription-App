# Project Requirements

## Project Overview

**Name:** Flutter_Laravel_Subscription_App  
**Type:** Mobile subscription application with admin panel  
**Timeline:** 3 days  
**Goal:** A production-ready subscription platform where users can register via OTP, browse plans, pay via Razorpay, and manage their subscriptions — backed by a Laravel REST API and a Filament admin panel.

---

## Tech Stack

### Backend
| Concern | Choice |
|---|---|
| Framework | Laravel 11 or 12 |
| PHP | >= 8.2 |
| Database | MySQL 8.0+ |
| Authentication | Laravel Sanctum (token-based) |
| Admin Panel | Filament v3+ |
| OTP Provider | Fast2SMS Quick SMS API |
| Payment Gateway | Razorpay (Test Mode) |
| Push Notifications | Firebase Cloud Messaging HTTP v1 API |
| Server | Apache / Nginx (local: `php artisan serve`) |

### Mobile App
| Concern | Choice |
|---|---|
| Framework | Flutter (latest stable) |
| State Management | Riverpod |
| HTTP Client | Dio |
| Secure Storage | flutter_secure_storage |
| Payment | Razorpay Flutter SDK |
| Push Notifications | Firebase Cloud Messaging (FCM) |
| Minimum Android SDK | 21 |
| Minimum iOS | 13.0 |

---

## Functional Requirements

### 1. OTP Authentication
- User enters a 10-digit Indian mobile number.
- Backend calls Fast2SMS Quick SMS API to send a 6-digit OTP.
- OTP is valid for 5 minutes; stored (hashed) in the database.
- On correct entry the user receives a Sanctum Bearer token.
- **Fallback:** When Fast2SMS is unavailable or in local dev, log the OTP to `storage/logs/laravel.log` and return it in the API response (dev mode only).
- New users are created automatically on first successful OTP verification.

### 2. Subscription Plans
| Plan | Price | Duration |
|---|---|---|
| Basic | ₹99 | 30 days |
| Standard | ₹249 | 90 days |
| Premium | ₹899 | 365 days |

- Plans are seeded in the database and manageable from the admin panel.
- A user can hold one active subscription at a time.
- Expiry is tracked by `ends_at` timestamp; a scheduled job marks expired subscriptions.

### 3. Payment — Razorpay (Test Mode)
- Flow: Flutter app requests order → Laravel creates Razorpay order server-side → Flutter opens Razorpay checkout → on success, Flutter sends `razorpay_payment_id`, `razorpay_order_id`, `razorpay_signature` to Laravel → Laravel verifies HMAC-SHA256 signature → subscription is activated.
- Only Test Mode credentials are used; no real money is charged.
- Every payment attempt (success or failure) is recorded in the `payments` table.

### 4. Push Notifications — Firebase Cloud Messaging HTTP v1
- FCM device token is registered on the backend when the user logs in.
- Notifications are sent from the admin panel (broadcast) or triggered by events (e.g., subscription expiry reminder at D-3).
- Uses the FCM HTTP v1 API with a Google service-account JSON for authentication (file is **never committed**).

### 5. Admin Panel — Filament v3
- **Dashboard:** Key metrics — total users, active subscriptions, revenue, pending payments.
- **Users:** List, view, manually verify/block.
- **Plans:** CRUD for subscription plans.
- **Subscriptions:** List, filter by status, manually extend/cancel.
- **Payments:** List, filter by status/plan, view detail.
- **Notifications:** Compose and send broadcast push notifications.

---

## Non-Functional Requirements

| Area | Requirement |
|---|---|
| Security | API keys, passwords, `.env`, service-account JSON never committed |
| API Design | RESTful JSON API; versioned under `/api/v1/` |
| Error Handling | Consistent JSON error envelope `{ "message": "...", "errors": {} }` |
| Validation | Server-side validation on all endpoints |
| Rate Limiting | OTP endpoint rate-limited (e.g., 3 requests / 10 min per phone) |
| Logging | All OTP sends, payment attempts, and FCM dispatches logged |
| Testing mode | Razorpay Test Mode only; Fast2SMS fallback in dev |

---

## Out of Scope (v1)
- Web frontend for end users
- Multiple simultaneous active subscriptions
- Refunds / payment reversal flows
- In-app purchase via Google Play / Apple App Store
- Automated test suite (unit / integration tests)
