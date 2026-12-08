# Flutter + Laravel Subscription App

A full-stack mobile subscription platform built with **Flutter** (mobile) and **Laravel** (backend), featuring OTP authentication, Razorpay payments, and a Filament admin panel.

---

## Features

| Feature | Status |
|---|---|
| OTP login via Fast2SMS (log fallback in dev) | Planned |
| Subscription plans (Basic / Standard / Premium) | Planned |
| Razorpay payment integration (Test Mode) | Planned |
| Active subscription tracking with expiry | Planned |
| Firebase Cloud Messaging push notifications | Planned |
| Filament v3 admin panel | Planned |

---

## Project Structure

```
Flutter_Laravel_Subscription_App/
├── backend/          # Laravel 11/12 REST API + Filament admin panel
├── mobile_app/       # Flutter mobile application
├── docs/
│   ├── project-requirements.md   # Full feature requirements
│   ├── architecture.md           # System design, DB schema, API spec
│   ├── implementation-plan.md    # 3-day sprint plan
│   └── setup-guide.md            # Local development setup instructions
├── .gitignore
└── README.md
```

---

## Tech Stack

**Backend**
- Laravel 11 or 12, PHP 8.2+
- MySQL 8.0+
- Laravel Sanctum (token auth)
- Filament v3 (admin panel)
- Razorpay PHP SDK
- kreait/laravel-firebase (FCM HTTP v1)
- Fast2SMS Quick SMS API

**Mobile**
- Flutter (latest stable)
- Riverpod (state management)
- Dio (HTTP client)
- flutter_secure_storage
- razorpay_flutter
- Firebase Cloud Messaging

---

## Documentation

Start here:

1. **[Project Requirements](docs/project-requirements.md)** — what we're building and why
2. **[Architecture](docs/architecture.md)** — system design, DB schema, API endpoints, auth & payment flows
3. **[Implementation Plan](docs/implementation-plan.md)** — day-by-day 3-day sprint breakdown
4. **[Setup Guide](docs/setup-guide.md)** — step-by-step local dev environment setup

---

## Quick Start

See [docs/setup-guide.md](docs/setup-guide.md) for full instructions.

```bash
# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve

# Mobile (separate terminal)
cd mobile_app
flutter pub get
flutter run
```

---

## Security

- All secrets live in `.env` — **never committed**.
- Firebase `service-account.json` lives in `backend/storage/app/firebase/` — **gitignored**.
- `google-services.json` and `GoogleService-Info.plist` — **gitignored**.
- Razorpay Test Mode only — no real payments.

---

## Subscription Plans

| Plan | Price | Duration |
|---|---|---|
| Basic | ₹99 | 30 days |
| Standard | ₹249 | 90 days |
| Premium | ₹899 | 365 days |

---

## Timeline

Built over **3 days**:
- Day 1: Backend scaffold, database, OTP auth, plans API
- Day 2: Payments, subscriptions, Filament admin panel
- Day 3: Flutter mobile app + FCM integration

---

## License

MIT
