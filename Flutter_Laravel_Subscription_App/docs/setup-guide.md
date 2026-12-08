# Setup Guide

This guide walks you through setting up both the Laravel backend and the Flutter mobile app from scratch on a local development machine.

---

## Prerequisites

### System Requirements

| Tool | Minimum Version | Check |
|---|---|---|
| PHP | 8.2+ | `php -v` |
| Composer | 2.x | `composer -V` |
| MySQL | 8.0+ | `mysql --version` |
| Node.js | 18+ (for Vite/Filament assets) | `node -v` |
| Flutter SDK | Latest stable | `flutter --version` |
| Android SDK | API 21+ | `flutter doctor` |
| Git | Any recent | `git --version` |

### Accounts & Credentials Required

| Service | Where to get |
|---|---|
| Razorpay Test API Keys | https://dashboard.razorpay.com → Settings → API Keys (Test Mode) |
| Fast2SMS API Key | https://www.fast2sms.com → Dev API |
| Firebase Project | https://console.firebase.google.com → New Project |
| Firebase Service Account JSON | Firebase Console → Project Settings → Service Accounts → Generate new private key |

> **Security:** Never commit `.env`, `service-account.json`, or any file containing API keys or passwords.

---

## Backend Setup (Laravel)

### 1. Create the Laravel project

```bash
cd Flutter_Laravel_Subscription_App/
composer create-project laravel/laravel backend
cd backend
```

### 2. Install required packages

```bash
composer require laravel/sanctum
composer require filament/filament:"^3.0" -W
composer require razorpay/razorpay
composer require kreait/laravel-firebase
```

### 3. Configure environment

Copy the example env file:
```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and fill in:
```dotenv
APP_NAME="Subscription App"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_app
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

SANCTUM_STATEFUL_DOMAINS=localhost

# Razorpay — TEST MODE ONLY
RAZORPAY_KEY_ID=rzp_test_XXXXXXXXXXXX
RAZORPAY_KEY_SECRET=your_razorpay_secret

# Fast2SMS
FAST2SMS_API_KEY=your_fast2sms_key

# Firebase (path to service-account JSON)
FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json

# OTP fallback (set to true in local dev)
OTP_LOG_FALLBACK=true
```

### 4. Create the MySQL database

```sql
CREATE DATABASE subscription_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Place Firebase service-account JSON

```
backend/storage/app/firebase/service-account.json
```

This path is gitignored. Do **not** move or rename the file without updating `FIREBASE_CREDENTIALS` in `.env`.

### 6. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed --class=PlanSeeder
```

### 7. Install Filament and create admin user

```bash
php artisan filament:install --panels
php artisan make:filament-user
```

Follow the prompts to set name, email, and password for the admin account.

### 8. Build Filament assets

```bash
npm install
npm run build
```

### 9. Start the development server

```bash
php artisan serve
```

API available at: `http://localhost:8000/api/v1/`  
Admin panel at: `http://localhost:8000/admin`

### 10. Schedule the expiry command (optional for local)

For local testing, run manually:
```bash
php artisan subscriptions:expire
```

For production, add to crontab:
```
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

---

## Mobile App Setup (Flutter)

### 1. Create the Flutter project

```bash
cd Flutter_Laravel_Subscription_App/
flutter create mobile_app --org com.example.subscriptionapp
cd mobile_app
```

### 2. Add dependencies to `pubspec.yaml`

```yaml
dependencies:
  flutter:
    sdk: flutter
  flutter_riverpod: ^2.5.1
  riverpod_annotation: ^2.3.5
  hooks_riverpod: ^2.5.1
  flutter_hooks: ^0.20.5
  dio: ^5.4.3
  flutter_secure_storage: ^9.2.2
  razorpay_flutter: ^1.3.6
  firebase_core: ^3.3.0
  firebase_messaging: ^15.1.0
  go_router: ^14.2.0
  freezed_annotation: ^2.4.4
  json_annotation: ^4.9.0

dev_dependencies:
  flutter_test:
    sdk: flutter
  build_runner: ^2.4.11
  riverpod_generator: ^2.4.0
  freezed: ^2.5.2
  json_serializable: ^6.8.0
```

Run:
```bash
flutter pub get
```

### 3. Firebase setup for Flutter

**Android:**
1. In Firebase Console → Project Settings → Your apps → Add app (Android)
2. Package name: `com.example.subscriptionapp`
3. Download `google-services.json` → place at `mobile_app/android/app/google-services.json`
4. Follow Firebase docs to add the Google Services plugin to `android/build.gradle` and `android/app/build.gradle`

**iOS (macOS only):**
1. Add iOS app in Firebase Console
2. Download `GoogleService-Info.plist` → place at `mobile_app/ios/Runner/GoogleService-Info.plist`

> `google-services.json` and `GoogleService-Info.plist` are gitignored — never commit them.

### 4. Configure the API base URL

Create `mobile_app/lib/core/api/api_config.dart`:
```dart
class ApiConfig {
  // Change to your machine's IP when running on a physical device
  static const String baseUrl = 'http://10.0.2.2:8000/api/v1'; // Android emulator
  // static const String baseUrl = 'http://localhost:8000/api/v1'; // iOS simulator
}
```

> For a physical Android device, replace `10.0.2.2` with your computer's local IP address.

### 5. Android minimum SDK

In `mobile_app/android/app/build.gradle`, ensure:
```gradle
minSdkVersion 21
```

### 6. Run the app

```bash
flutter run
```

Or with a specific device:
```bash
flutter run -d <device_id>
flutter devices  # list available devices
```

---

## Testing the Integration

### 1. OTP Flow (local dev with log fallback)

```bash
# Send OTP
curl -X POST http://localhost:8000/api/v1/auth/send-otp \
  -H "Content-Type: application/json" \
  -d '{"phone": "9000000000"}'

# Check OTP in log
tail -f backend/storage/logs/laravel.log

# Verify OTP (replace 123456 with OTP from log)
curl -X POST http://localhost:8000/api/v1/auth/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"phone": "9000000000", "otp": "123456"}'
```

### 2. Plans API

```bash
curl http://localhost:8000/api/v1/plans
```

### 3. Razorpay Test Payment

Use Razorpay test card:
- Card number: `4111 1111 1111 1111`
- Expiry: any future date
- CVV: any 3 digits
- OTP: `1234`

---

## Common Issues

| Issue | Solution |
|---|---|
| `CORS error` from Flutter | Ensure `fruitcake/laravel-cors` or Laravel's built-in CORS is configured for `localhost` |
| `Connection refused` on device | Use your machine's LAN IP, not `localhost` or `10.0.2.2` |
| `FCM not working` | Confirm `google-services.json` is in place; check Firebase Console → Cloud Messaging is enabled |
| `Razorpay signature mismatch` | Double-check `RAZORPAY_KEY_SECRET` matches the Test key in Razorpay dashboard |
| `OTP not sending` | Check `OTP_LOG_FALLBACK=true` in `.env`; OTP will appear in `laravel.log` |
| Filament assets 404 | Run `npm run build` inside the backend directory |

---

## Environment Variables Quick Reference

| Variable | Description | Example |
|---|---|---|
| `DB_DATABASE` | MySQL database name | `subscription_app` |
| `RAZORPAY_KEY_ID` | Razorpay Test Key ID | `rzp_test_...` |
| `RAZORPAY_KEY_SECRET` | Razorpay Test Key Secret | (secret) |
| `FAST2SMS_API_KEY` | Fast2SMS API key | (secret) |
| `FIREBASE_CREDENTIALS` | Path to service-account JSON | `storage/app/firebase/service-account.json` |
| `OTP_LOG_FALLBACK` | Skip SMS, log OTP instead | `true` |
