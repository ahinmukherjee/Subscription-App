# Implementation Plan — 3-Day Sprint

## Overview

| Day | Focus | Deliverable |
|---|---|---|
| Day 1 | Backend foundation — project scaffold, DB, Auth, Plans API | Working OTP login + plans list endpoint |
| Day 2 | Payments, Subscriptions, Filament Admin Panel | Full payment flow + admin CRUD |
| Day 3 | Flutter mobile app + FCM notifications + integration | End-to-end working app |

---

## Day 1 — Backend Foundation

### Morning (3–4 h)

**Task 1.1 — Laravel project scaffold**
- `composer create-project laravel/laravel backend`
- Install packages: `laravel/sanctum`, `filament/filament`, `razorpay/razorpay`, `kreait/laravel-firebase`
- Configure `.env`: `APP_*`, `DB_*`, `SANCTUM_*`
- Publish Sanctum & Filament configs

**Task 1.2 — Database migrations**
- Create migrations for: `users` (add `phone`, `fcm_token`, `is_active`), `otp_codes`, `plans`, `subscriptions`, `payments`
- Run `php artisan migrate`

**Task 1.3 — Plan seeder**
- Seed the three plans: Basic ₹99/30d, Standard ₹249/90d, Premium ₹899/365d
- Run `php artisan db:seed --class=PlanSeeder`

### Afternoon (3–4 h)

**Task 1.4 — OTP Authentication**
- `OtpCode` model + `OtpService` (Fast2SMS HTTP call + log fallback)
- `AuthController@sendOtp` — validate phone, rate-limit (3/10 min), send OTP
- `AuthController@verifyOtp` — verify hash, issue Sanctum token, create user
- `AuthController@logout` — revoke token
- Routes under `api/v1/auth/`

**Task 1.5 — Plans API**
- `PlanController@index` — return active plans (public route)
- `GET /api/v1/plans`

**Task 1.6 — User profile endpoint**
- `GET /api/v1/user` — return authenticated user
- `PUT /api/v1/user` — update name / FCM token

**Day 1 Verification**
- [ ] `POST /api/v1/auth/send-otp` returns 200, OTP appears in log
- [ ] `POST /api/v1/auth/verify-otp` returns Sanctum token
- [ ] `GET /api/v1/plans` returns 3 plans
- [ ] `GET /api/v1/user` (with token) returns user data

---

## Day 2 — Payments, Subscriptions, Admin Panel

### Morning (3–4 h)

**Task 2.1 — Razorpay integration**
- Add `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET` to `.env`
- `config/razorpay.php`
- `PaymentService` — `createOrder(amount, currency)`, `verifySignature(payload)`
- `PaymentController@createOrder` — create Razorpay order, save pending `Payment` record
- `PaymentController@verifyPayment` — verify signature, update payment status

**Task 2.2 — Subscription activation**
- `SubscriptionService@activate(user, plan, payment)` — create/renew subscription record
- `SubscriptionController@show` — return active subscription
- `SubscriptionController@store` — called after payment verify (or from verifyPayment internally)

**Task 2.3 — Expiry command**
- `php artisan make:command ExpireSubscriptions`
- Marks subscriptions with `ends_at < now` as `expired`
- Register in `app/Console/Kernel.php` to run daily

### Afternoon (3–4 h)

**Task 2.4 — Filament Admin Panel**
- Create Filament user for admin: `php artisan make:filament-user`
- `UserResource` — list, view, toggle `is_active`
- `PlanResource` — full CRUD, toggle `is_active`
- `SubscriptionResource` — list, filter by status, manual extend/cancel action
- `PaymentResource` — list, filter by status, view detail
- **Dashboard widgets:** total users, active subscriptions, total revenue, pending payments

**Task 2.5 — Notification infrastructure**
- `NotificationService` — FCM HTTP v1 send (single token + broadcast)
- `NotificationResource` (Filament) — compose title/body, send broadcast to all users with FCM token
- Subscription expiry reminder: D-3 notification triggered by scheduled command

**Day 2 Verification**
- [ ] `POST /api/v1/payment/order` creates Razorpay order
- [ ] `POST /api/v1/payment/verify` with valid test signature activates subscription
- [ ] `GET /api/v1/subscription` returns active subscription
- [ ] Admin panel accessible at `/admin`, resources load without errors
- [ ] Broadcast notification sends via FCM (check Firebase console)

---

## Day 3 — Flutter Mobile App

### Morning (3–4 h)

**Task 3.1 — Flutter project scaffold**
- `flutter create mobile_app --org com.example.subscriptionapp`
- Add to `pubspec.yaml`:
  - `flutter_riverpod`, `riverpod_annotation`, `hooks_riverpod`
  - `dio`, `flutter_secure_storage`
  - `razorpay_flutter`
  - `firebase_core`, `firebase_messaging`
  - `go_router`
  - `freezed_annotation`, `json_annotation` (+ build_runner devDeps)

**Task 3.2 — Core infrastructure**
- `ApiClient` — Dio with base URL from env, auth interceptor (reads token from secure storage)
- `SecureStorage` wrapper — `saveToken`, `getToken`, `deleteToken`
- `AppRouter` — routes: splash → phone entry → OTP → home → plans → payment result

**Task 3.3 — Auth feature**
- `AuthRepository` — `sendOtp(phone)`, `verifyOtp(phone, otp)`, `logout()`
- `AuthNotifier` (Riverpod StateNotifier) — state: unauthenticated / loading / authenticated
- Screens: `PhoneScreen`, `OtpScreen`

### Afternoon (3–4 h)

**Task 3.4 — Plans & Subscription feature**
- `PlanRepository` — `getPlans()`
- `SubscriptionRepository` — `getSubscription()`
- `PlansScreen` — list plans, "Subscribe" button
- `HomeScreen` — show active subscription, expiry countdown

**Task 3.5 — Payment feature**
- `PaymentRepository` — `createOrder(planId)`, `verifyPayment(payload)`
- `PaymentNotifier` — orchestrates: createOrder → open Razorpay checkout → verifyPayment → navigate
- Handle `PaymentSuccessResponse`, `PaymentFailureResponse`, `ExternalWalletResponse`

**Task 3.6 — FCM setup**
- Initialize `firebase_core` in `main.dart`
- Request notification permission
- Register FCM token with backend on login
- Handle foreground / background messages

**Task 3.7 — Final integration & polish**
- Splash screen (check stored token, navigate accordingly)
- Loading states, error snackbars, form validation
- Logout flow (revoke Sanctum token, clear secure storage)

**Day 3 Verification**
- [ ] App launches, phone entry screen shown
- [ ] OTP flow completes, token stored securely
- [ ] Plans list loads from API
- [ ] Razorpay test checkout opens, test payment completes
- [ ] Subscription status screen shows correct plan & expiry
- [ ] Push notification received from admin panel broadcast

---

## Risk Register & Mitigations

| Risk | Likelihood | Mitigation |
|---|---|---|
| Fast2SMS quota exceeded | Medium | Log fallback — OTP in response for dev |
| Razorpay sandbox issues | Low | Use test credentials; check Razorpay dashboard |
| FCM HTTP v1 auth complexity | Medium | Use `kreait/laravel-firebase` which handles OAuth2 |
| Flutter build issues (Android SDK) | Low | Ensure Android SDK / JDK path set; use `flutter doctor` |
| Time overrun on Day 3 | Medium | Prioritize auth + plans + payment; FCM is nice-to-have |

---

## Anything Left Unfinished

If the 3-day timeline runs short, document the following as incomplete:

- iOS platform configuration (requires macOS + Xcode)
- Subscription renewal flow (user re-subscribes before expiry)
- Advanced Filament dashboard charts (revenue over time)
- Notification history / read receipts
- Deep link handling for payment redirect

---

## Definition of Done

A feature is considered done when:
1. The API endpoint returns correct JSON for both happy path and error cases.
2. The Flutter screen renders the data and handles loading/error states.
3. No secrets are committed to version control.
4. The feature is manually tested end-to-end on a physical device or emulator.
