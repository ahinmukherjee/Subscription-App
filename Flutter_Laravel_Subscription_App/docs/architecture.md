# Architecture

## System Overview

```
┌──────────────────────────────────────────────────────────────┐
│                        Flutter App                           │
│  (Riverpod · Dio · flutter_secure_storage · Razorpay SDK)   │
└────────────────────────┬─────────────────────────────────────┘
                         │  HTTPS REST  /api/v1/
                         ▼
┌──────────────────────────────────────────────────────────────┐
│                    Laravel Backend                           │
│  ┌──────────────┐  ┌──────────────┐  ┌────────────────────┐ │
│  │  API Routes  │  │  Controllers │  │   Sanctum Auth     │ │
│  └──────┬───────┘  └──────┬───────┘  └────────────────────┘ │
│         │                 │                                  │
│  ┌──────▼─────────────────▼──────────────────────────────┐  │
│  │                    Service Layer                       │  │
│  │  OtpService · SubscriptionService · PaymentService    │  │
│  │  NotificationService                                   │  │
│  └──────┬────────────────────────────────────┬───────────┘  │
│         │                                    │              │
│  ┌──────▼───────┐                   ┌────────▼────────────┐ │
│  │   MySQL DB   │                   │   External APIs     │ │
│  │  (Eloquent)  │                   │  Fast2SMS · Razorpay│ │
│  └──────────────┘                   │  Firebase FCM v1    │ │
│                                     └─────────────────────┘ │
│  ┌────────────────────────────────────────────────────────┐  │
│  │              Filament v3 Admin Panel  (/admin)         │  │
│  └────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────┘
```

---

## Backend Directory Layout (Laravel)

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/V1/
│   │   │   ├── AuthController.php          # OTP send & verify
│   │   │   ├── PlanController.php          # List plans
│   │   │   ├── SubscriptionController.php  # Subscribe, status
│   │   │   └── PaymentController.php       # Create order, verify
│   │   ├── Middleware/
│   │   │   └── EnsureActiveSubscription.php
│   │   └── Requests/                       # Form Request validation
│   ├── Models/
│   │   ├── User.php
│   │   ├── OtpCode.php
│   │   ├── Plan.php
│   │   ├── Subscription.php
│   │   └── Payment.php
│   ├── Services/
│   │   ├── OtpService.php
│   │   ├── SubscriptionService.php
│   │   ├── PaymentService.php
│   │   └── NotificationService.php
│   ├── Filament/
│   │   └── Resources/
│   │       ├── UserResource.php
│   │       ├── PlanResource.php
│   │       ├── SubscriptionResource.php
│   │       ├── PaymentResource.php
│   │       └── NotificationResource.php
│   └── Console/Commands/
│       └── ExpireSubscriptions.php         # Scheduled: daily
├── database/
│   ├── migrations/
│   └── seeders/
│       └── PlanSeeder.php
├── routes/
│   └── api.php                             # /api/v1/* routes
├── config/
│   ├── razorpay.php
│   ├── fast2sms.php
│   └── fcm.php
└── storage/
    └── app/
        └── firebase/                       # service-account.json (gitignored)
```

---

## Mobile App Directory Layout (Flutter)

```
mobile_app/
├── lib/
│   ├── main.dart
│   ├── app/
│   │   ├── app.dart                        # MaterialApp + ProviderScope
│   │   └── router.dart                     # go_router routes
│   ├── core/
│   │   ├── api/
│   │   │   ├── api_client.dart             # Dio instance + interceptors
│   │   │   └── api_endpoints.dart
│   │   ├── storage/
│   │   │   └── secure_storage.dart         # flutter_secure_storage wrapper
│   │   └── theme/
│   │       └── app_theme.dart
│   ├── features/
│   │   ├── auth/
│   │   │   ├── data/                       # OtpRepository, AuthRepository
│   │   │   ├── domain/                     # models
│   │   │   └── presentation/              # screens + Riverpod providers
│   │   ├── plans/
│   │   │   ├── data/
│   │   │   ├── domain/
│   │   │   └── presentation/
│   │   ├── subscription/
│   │   │   ├── data/
│   │   │   ├── domain/
│   │   │   └── presentation/
│   │   └── payment/
│   │       ├── data/
│   │       ├── domain/
│   │       └── presentation/
│   └── shared/
│       ├── widgets/
│       └── utils/
├── assets/
│   ├── images/
│   └── fonts/
├── android/
├── ios/
└── pubspec.yaml
```

---

## Database Schema

### `users`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar(255) | nullable (set after OTP) |
| phone | varchar(15) | unique |
| fcm_token | varchar(255) | nullable |
| is_active | boolean | default true |
| created_at / updated_at | timestamp | |

### `otp_codes`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| phone | varchar(15) | |
| code | varchar(255) | bcrypt hash |
| expires_at | timestamp | now + 5 min |
| used_at | timestamp | nullable |
| created_at / updated_at | timestamp | |

### `plans`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar(100) | Basic / Standard / Premium |
| price | decimal(8,2) | in INR |
| duration_days | int | 30 / 90 / 365 |
| is_active | boolean | default true |
| created_at / updated_at | timestamp | |

### `subscriptions`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | bigint FK → users | |
| plan_id | bigint FK → plans | |
| starts_at | timestamp | |
| ends_at | timestamp | |
| status | enum | active, expired, cancelled |
| created_at / updated_at | timestamp | |

### `payments`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | bigint FK → users | |
| subscription_id | bigint FK → subscriptions | nullable |
| plan_id | bigint FK → plans | |
| razorpay_order_id | varchar(100) | |
| razorpay_payment_id | varchar(100) | nullable |
| razorpay_signature | varchar(255) | nullable |
| amount | decimal(8,2) | in INR |
| currency | varchar(10) | INR |
| status | enum | pending, captured, failed |
| created_at / updated_at | timestamp | |

---

## API Endpoints  `/api/v1/`

### Auth (public)
| Method | URI | Description |
|---|---|---|
| POST | `/auth/send-otp` | Send OTP to phone number |
| POST | `/auth/verify-otp` | Verify OTP, return Sanctum token |

### Plans (public)
| Method | URI | Description |
|---|---|---|
| GET | `/plans` | List all active plans |

### Subscriptions (authenticated)
| Method | URI | Description |
|---|---|---|
| GET | `/subscription` | Current user's active subscription |
| POST | `/subscription` | Initiate subscription (after payment) |

### Payments (authenticated)
| Method | URI | Description |
|---|---|---|
| POST | `/payment/order` | Create Razorpay order server-side |
| POST | `/payment/verify` | Verify signature & activate subscription |

### User (authenticated)
| Method | URI | Description |
|---|---|---|
| GET | `/user` | Get profile |
| PUT | `/user` | Update name / FCM token |
| POST | `/auth/logout` | Revoke token |

---

## Authentication Flow

```
Flutter                          Laravel
  │                                │
  ├─ POST /auth/send-otp ─────────►│
  │   { phone: "9XXXXXXXXX" }      │── OtpService.send()
  │                                │    Fast2SMS OR log fallback
  │◄─ 200 { message: "OTP sent" } ─┤
  │                                │
  ├─ POST /auth/verify-otp ────────►│
  │   { phone, otp }               │── OtpService.verify()
  │                                │── User::firstOrCreate()
  │◄─ 200 { token, user } ─────────┤── Sanctum token issued
```

## Payment Flow

```
Flutter                          Laravel                    Razorpay
  │                                │                           │
  ├─ POST /payment/order ─────────►│── RazorpayService ───────►│
  │   { plan_id }                  │   createOrder(amount)     │
  │◄─ { order_id, amount, key } ───┤◄── { id, amount } ────────┤
  │                                │                           │
  ├─ [Razorpay Checkout opens] ────────────────────────────────►│
  │◄─ { payment_id, order_id,  ────────────────────────────────┤
  │     signature }                │                           │
  │                                │                           │
  ├─ POST /payment/verify ─────────►│
  │   { payment_id, order_id,      │── HMAC-SHA256 verify
  │     signature, plan_id }       │── Payment record saved
  │◄─ 200 { subscription } ────────┤── Subscription activated
```

---

## Security Notes

- All secrets in `.env` — never committed.
- Firebase service-account JSON stored in `storage/app/firebase/` — gitignored.
- Sanctum tokens stored in `flutter_secure_storage` (Keystore / Keychain).
- OTP codes stored as bcrypt hashes; deleted after use.
- Razorpay signature verified server-side before activating subscription.
- OTP endpoint rate-limited via Laravel's built-in throttle middleware.
