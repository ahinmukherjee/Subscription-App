# Implementation Plan — Laravel Backend Completion

> **Project root:** `D:\Program_Files\Html_programs\Project_create\Subscription_App_Flutter-Laravel\Flutter_Laravel_Subscription_App`
> **Backend root:** `…\backend\`
> **Laravel version installed:** 13.37.0 (PHP 8.4.26, Composer 2.10.3)
> **Last explored:** 2026-10-19 session + current planning session

---

## Findings from Codebase Inspection

### What is already correct (do not change)
- `otps` migration already has `attempts` column (`unsignedTinyInteger`, default 0) — **no new migration needed**.
- `AuthController::requestOtp` already implements: bcrypt hashing (`Hash::make`), 5-min expiry, rate limit 3 requests / 10 min (`RateLimiter::hit($key, 600)`), never returns OTP in response.
- `AuthController::verifyOtp` already implements: `Hash::check`, `attempts` increment before check, 5-attempt cap per OTP record (query filters `attempts < 5`), marks `verified_at` on success.
- `AuthController::logout` already calls `$request->user()->currentAccessToken()->delete()` — correct.
- `AuthController::me` already returns `{success, data}` and hides placeholder email.
- `bootstrap/app.php` already registers consistent `{success, message, errors}` JSON shapes for 401, 404, and 422 exception types.
- `AdminMiddleware` is already registered as the `admin` alias in `bootstrap/app.php`.
- All models have correct `$fillable`, casts, and relationships.
- All controllers already return `{success, message?, data?}` format consistently — **no controller response-format fixes needed**.
- `PlanController`, `SubscriptionController`, `PaymentController`, `NotificationController`, `DeviceTokenController`, `AdminController` are all complete.

### What needs fixing
1. **AGENTS.md / laravel/boost not installed** — the workspace rule in `backend/AGENTS.md` requires `composer require laravel/boost --dev` + `php artisan boost:install` before any other work. This regenerates `AGENTS.md` with app-specific guidelines.
2. **Route names mismatch the brief** — the brief requires `POST /api/auth/send-otp` and `POST /api/auth/verify-otp`. The current routes are `POST /api/auth/request-otp` and `POST /api/auth/verify-otp`. The verify-otp path is already correct. Only the send-otp path needs an alias/rename.
3. **Profile GET/PUT missing** — `GET /api/profile` and `PUT /api/profile` do not exist. Only `GET /api/auth/me` and no profile update endpoint exist. A `ProfileController` with these two routes behind `auth:sanctum` is required.
4. **Plan seeder wrong names and prices** — current seeder has: Basic ₹99/30d ✅, Pro ₹199/30d ✗ (should be Standard ₹249/90d), Annual ₹1499/365d ✗ (should be Premium ₹899/365d). The existing Pro and Annual rows in the DB need to be deactivated and replaced with Standard and Premium.
5. **`APP_ADMIN_IDS` not set** — `.env` has `APP_ADMIN_IDS=` (empty). Admin endpoints return 403 until this is set. Document this as a manual prerequisite, not a code change.
6. **`laravel/pao` in composer.json dev dependencies** — this appears to be a typo for `laravel/pail` which is also listed; harmless but worth noting in progress doc.

### Route audit (complete)
| Method | Path | Middleware | Controller::method | Status |
|--------|------|------------|-------------------|--------|
| GET | /api/auth/status | — | AuthController::status | ✅ OK |
| POST | /api/auth/request-otp | — | AuthController::requestOtp | ⚠️ Path should also be /send-otp per brief |
| POST | /api/auth/verify-otp | — | AuthController::verifyOtp | ✅ OK |
| GET | /api/plans | — | PlanController::index | ✅ OK |
| GET | /api/plans/{plan} | — | PlanController::show | ✅ OK |
| GET | /api/auth/me | auth:sanctum | AuthController::me | ✅ OK |
| POST | /api/auth/logout | auth:sanctum | AuthController::logout | ✅ OK |
| GET | /api/user | auth:sanctum | closure | ✅ OK (legacy) |
| GET | /api/subscriptions | auth:sanctum | SubscriptionController::index | ✅ OK |
| GET | /api/subscriptions/active | auth:sanctum | SubscriptionController::active | ✅ OK |
| POST | /api/subscriptions | auth:sanctum | SubscriptionController::store | ✅ OK |
| POST | /api/subscriptions/{subscription}/cancel | auth:sanctum | SubscriptionController::cancel | ✅ OK |
| GET | /api/payments | auth:sanctum | PaymentController::index | ✅ OK |
| POST | /api/payments/create-order | auth:sanctum | PaymentController::createOrder | ✅ OK |
| POST | /api/payments/verify | auth:sanctum | PaymentController::verify | ✅ OK |
| POST | /api/device-tokens | auth:sanctum | DeviceTokenController::store | ✅ OK |
| DELETE | /api/device-tokens | auth:sanctum | DeviceTokenController::destroy | ✅ OK |
| GET | /api/notifications | auth:sanctum | NotificationController::index | ✅ OK |
| GET | /api/notifications/unread-count | auth:sanctum | NotificationController::unreadCount | ✅ OK |
| POST | /api/notifications/{notification}/read | auth:sanctum | NotificationController::markRead | ✅ OK |
| POST | /api/notifications/mark-all-read | auth:sanctum | NotificationController::markAllRead | ✅ OK |
| GET | /api/admin/stats | auth:sanctum + admin | AdminController::stats | ✅ OK |
| GET | /api/admin/users | auth:sanctum + admin | AdminController::users | ✅ OK |
| GET | /api/admin/subscriptions | auth:sanctum + admin | AdminController::subscriptions | ✅ OK |
| GET | /api/admin/payments | auth:sanctum + admin | AdminController::payments | ✅ OK |
| POST | /api/admin/notifications/broadcast | auth:sanctum + admin | AdminController::broadcastNotification | ✅ OK |
| POST | /api/admin/plans | auth:sanctum + admin | PlanController::store | ✅ OK |
| PUT | /api/admin/plans/{plan} | auth:sanctum + admin | PlanController::update | ✅ OK |
| DELETE | /api/admin/plans/{plan} | auth:sanctum + admin | PlanController::destroy | ✅ OK |
| **MISSING** | GET /api/profile | auth:sanctum | — | ❌ Create |
| **MISSING** | PUT /api/profile | auth:sanctum | — | ❌ Create |

---

## Implementation Plan

- [ ] 1. Install Laravel Boost (AGENTS.md prerequisite)
      The workspace rule in `backend/AGENTS.md` requires boost to be installed before any code changes.
      Run `composer require laravel/boost --dev` then `php artisan boost:install` from the backend directory.
      After install, re-read `backend/AGENTS.md` — if it now contains app-specific build/test commands that differ from the plan below, follow those commands for all subsequent verification steps.
      Files: `backend/composer.json`, `backend/composer.lock`, `backend/AGENTS.md` (all modified by the commands)
      Verify: `php artisan --version` completes without error and `backend/AGENTS.md` no longer contains only the generic boost-install bootstrap text.

- [ ] 2. Verify PHP and Composer availability
      From `backend/`, run `php -v` and `composer -V`. Confirm PHP ≥ 8.3 and Composer 2.x are present.
      This is a check, not an installation — the PROJECT_PROGRESS.md records PHP 8.4.26 and Composer 2.10.3 as already installed.
      Files: none
      Verify: Both commands print version strings without error. If either is missing, follow the install instructions in AGENTS.md for Windows PowerShell before proceeding.

- [ ] 3. Add `POST /api/auth/send-otp` route alias
      The brief requires the OTP-request endpoint to be reachable at `POST /api/auth/send-otp` in addition to (or instead of) the existing `POST /api/auth/request-otp`. Add a second route entry pointing to the same `AuthController::requestOtp` method so both paths work. Do NOT delete the existing `request-otp` route yet, to avoid breaking any clients in development.
      In `routes/api.php`, inside the `prefix('auth')` group, add:
      ```php
      Route::post('/send-otp', [AuthController::class, 'requestOtp']);
      ```
      Files: `backend/routes/api.php`
      Verify: `php artisan route:list --path=api/auth` shows both `api/auth/request-otp` and `api/auth/send-otp` mapped to `AuthController@requestOtp`.

- [ ] 4. Create `ProfileController` with GET and PUT profile endpoints
      The brief requires `GET /api/profile` (return current user) and `PUT /api/profile` (update name and/or real email). No such controller or routes exist.
      Decision: implement as a dedicated `ProfileController` rather than adding methods to `AuthController`, to keep concerns separated. The `me` endpoint on AuthController remains for backward compatibility.
      Create `backend/app/Http/Controllers/Api/ProfileController.php` with:
      - `show(Request $request): JsonResponse` — returns `{success:true, data:{id, name, phone, email, created_at}}` with placeholder email mapped to `null`. Identical data shape to `AuthController::me`.
      - `update(Request $request): JsonResponse` — validates `name` (optional, string, max 255) and `email` (optional, email, max 255, unique:users,email,{user->id}). Updates only the fields provided. If the user currently has a placeholder email and provides a real email, replaces it. Returns updated user in `{success:true, message:'Profile updated.', data:{...}}`.
      Then add both routes to `routes/api.php` inside the `auth:sanctum` middleware group:
      ```php
      Route::get('/profile',  [ProfileController::class, 'show']);
      Route::put('/profile',  [ProfileController::class, 'update']);
      ```
      Add the `use App\Http\Controllers\Api\ProfileController;` import at the top of `api.php`.
      Files: `backend/app/Http/Controllers/Api/ProfileController.php` (create), `backend/routes/api.php` (modify)
      Verify: `php artisan route:list --path=api/profile` shows GET and PUT `/api/profile` both under `auth:sanctum` middleware.

- [ ] 5. Correct the Plans seeder (Basic/Standard/Premium at correct prices)
      The current `PlanSeeder` uses `firstOrCreate` which will not update rows that already exist with wrong prices. The existing DB rows are: Basic ₹99/30d (correct), Pro ₹199/30d (wrong), Annual ₹1499/365d (wrong).
      Replace `PlanSeeder::run()` to use `updateOrCreate(['name' => ...], [...])` for all three correct plans:
      - Basic: ₹99.00 / 30 days
      - Standard: ₹249.00 / 90 days
      - Premium: ₹899.00 / 365 days
      Also deactivate the old `Pro` and `Annual` rows (set `is_active = false`) so they don't appear in the public plans list. Use `Plan::where('name', 'Pro')->update(['is_active' => false])` and the same for `Annual` inside `run()`, placed before the `updateOrCreate` calls.
      Files: `backend/database/seeders/PlanSeeder.php`
      Verify: Run `php artisan db:seed --class=PlanSeeder` from the backend directory. Then run `php artisan tinker --execute="App\Models\Plan::active()->get(['name','price','duration_days'])"` and confirm three rows: Basic/99/30, Standard/249/90, Premium/899/365.

- [ ] 6. Run pending migrations
      Check migration status and apply any pending migrations (there should be none since all 11 migrations are recorded as ran in PROJECT_PROGRESS.md, but confirm before proceeding).
      Run `php artisan migrate:status` from the backend directory. If any migration shows `Pending`, run `php artisan migrate`. Never run `migrate:fresh` or `migrate:reset`.
      Files: none (database only)
      Verify: `php artisan migrate:status` shows all migrations as `Ran` with no `Pending` entries.

- [ ] 7. Run the corrected seeder
      This step executes after step 5 (seeder file corrected) and step 6 (migrations confirmed current).
      Run `php artisan db:seed --class=PlanSeeder` from the backend directory. This is safe and idempotent — `updateOrCreate` will not duplicate rows.
      Files: none (database only)
      Verify: Run `php artisan tinker --execute="echo json_encode(App\Models\Plan::active()->orderBy('price')->get(['name','price','duration_days'])->toArray());"` and confirm output contains Basic ₹99/30, Standard ₹249/90, Premium ₹899/365.

- [ ] 8. Clear application caches after all changes
      Run the full cache clear sequence to ensure no stale config, route, or autoload cache interferes with testing.
      ```
      php artisan config:clear
      php artisan route:clear
      php artisan cache:clear
      composer dump-autoload
      ```
      Files: none
      Verify: All four commands complete without error. `php artisan route:list --path=api` renders the full route list including the two new profile routes and the new send-otp alias.

- [ ] 9. Run the automated test suite
      Run `php artisan test` from the backend directory (this is the project's test command per `composer.json` scripts).
      If any test fails due to the new ProfileController or PlanSeeder changes, fix the failing test or the code — do not skip tests.
      Files: `backend/tests/` (fix only if tests exist and fail — do not write new tests in this step)
      Verify: `php artisan test` completes with 0 failures (or the same number as before this task if baseline failures pre-exist — document any pre-existing failures in PROJECT_PROGRESS.md).

- [ ] 10. Manual API test: Authentication endpoints
      Start the dev server with `php artisan serve` (keep running for all test steps).
      Test each case using `Invoke-WebRequest` (PowerShell) or curl. Document pass/fail in PROJECT_PROGRESS.md.

      **TC-01** `GET /api/auth/status` → 200, `{"success":true,"message":"Authentication API is working."}`

      **TC-02** `POST /api/auth/send-otp` with `{"phone":"9000000001"}` → 200, `{"success":true,"message":"OTP generated..."}` (the new alias route)

      **TC-03** `POST /api/auth/send-otp` — repeat the same call 4 times more (5 total within 10 min) → 4th attempt returns 429 with `success:false` and a wait-time message (rate limit: 3 per 10 min)

      **TC-04** `POST /api/auth/send-otp` with `{"phone":"9000000002"}` → 200. Read OTP from `storage/logs/laravel.log` (search `[SMS-DEV]`). Then `POST /api/auth/verify-otp` with wrong OTP 5 times → first 4 return 422 with remaining count message; 5th returns 422 "OTP locked" message.

      **TC-05** `POST /api/auth/send-otp` with `{"phone":"9000000003"}` → 200. Read OTP from log. `POST /api/auth/verify-otp` with correct OTP → 200, response contains `token`, `token_type: "Bearer"`, and `user` object with `email: null`.

      **TC-06** `GET /api/auth/me` with `Authorization: Bearer <token from TC-05>` → 200, correct user profile.

      **TC-07** `GET /api/profile` with `Authorization: Bearer <token from TC-05>` → 200, same profile data shape.

      **TC-08** `PUT /api/profile` with `{"name":"Test User","email":"test@example.com"}` and bearer token → 200, `{"success":true,"message":"Profile updated.","data":{...,"name":"Test User","email":"test@example.com"}}`.

      **TC-09** `GET /api/plans` (no auth) → 200, array of exactly 3 plans: Basic ₹99, Standard ₹249, Premium ₹899.

      **TC-10** `POST /api/auth/logout` with bearer token → 200. Then `GET /api/auth/me` with same token → 401.

      Files: none (testing only — record results in PROJECT_PROGRESS.md)
      Verify: All 10 test cases pass. Document any failure with the actual response body.

- [ ] 11. Update PROJECT_PROGRESS.md
      Record all changes made in this task: new route alias, new ProfileController, corrected PlanSeeder, test results for TC-01 through TC-10, any pre-existing test failures, and the next recommended task.
      Preserve all existing content — add new sections at the end of relevant tables rather than replacing them.
      Files: `PROJECT_PROGRESS.md` (project root, NOT in backend/)
      Verify: File is saved and readable. The "Last updated" date at the top reflects today's date. Section 7 (Complete API Route List) includes `/api/auth/send-otp`, `GET /api/profile`, and `PUT /api/profile`. Section 8 (Test Results) is updated with TC-01 through TC-10 results from this session.

---

## Notes and Decisions

### Laravel 13 compatibility — no downgrade needed
Laravel 13.37.0 is installed, PHP 8.4.26 satisfies the `^8.3` requirement. All existing code uses Laravel 13-compatible APIs: Sanctum 4.x, anonymous migration classes, `casts()` method (not `$casts` array), `Application::configure()` bootstrap style. No breaking changes found. Do NOT downgrade.

### OTP `attempts` column — no new migration needed
The `create_otps_table` migration already includes `$table->unsignedTinyInteger('attempts')->default(0)`. The `AuthController::verifyOtp` already queries `where('attempts', '<', 5)` and increments before checking the hash. This is fully implemented and matches the brief's 5-attempt maximum requirement.

### Route alias vs rename
Adding `/send-otp` as a second route (keeping `/request-otp`) is safer than renaming, because the dev server may have been tested against `request-otp` and removing it would break the existing test assertions documented in PROJECT_PROGRESS.md. The Flutter app will use `/send-otp` per the brief.

### ProfileController vs AuthController methods
A separate `ProfileController` is cleaner and follows the existing controller-per-resource pattern in `app/Http/Controllers/Api/`. The `me` endpoint on `AuthController` stays as-is for backward compatibility.

### PlanSeeder: updateOrCreate + deactivate old rows
Using `updateOrCreate` on `name` as the unique key means re-running the seeder is safe. The old `Pro` and `Annual` rows are deactivated rather than deleted to preserve any existing subscription foreign-key references in the `subscriptions` table (which has `restrictOnDelete` on `plan_id`).

### Response format — already consistent
All controllers already return `{success, message?, data?}`. No controller rewrites are needed for format consistency.

### APP_ADMIN_IDS
This is a manual `.env` configuration step, not a code change. The plan records it as a prerequisite note. Set `APP_ADMIN_IDS=<your user id>` in `.env` and run `php artisan config:clear` to enable admin endpoints.

---

## Test Cases Summary

| # | Endpoint | Scenario | Expected |
|---|----------|----------|----------|
| TC-01 | GET /api/auth/status | — | 200, success:true |
| TC-02 | POST /api/auth/send-otp | Valid phone | 200, OTP generated |
| TC-03 | POST /api/auth/send-otp | 4th request same phone in <10min | 429, rate limit |
| TC-04 | POST /api/auth/verify-otp | 5 wrong OTPs | 422×4 with count, 422 locked on 5th |
| TC-05 | POST /api/auth/verify-otp | Correct OTP | 200, token issued, email:null |
| TC-06 | GET /api/auth/me | Valid token | 200, correct user data |
| TC-07 | GET /api/profile | Valid token | 200, same user data |
| TC-08 | PUT /api/profile | Update name + email | 200, updated data |
| TC-09 | GET /api/plans | No auth | 200, 3 plans (Basic/Standard/Premium) |
| TC-10 | POST /api/auth/logout then GET /api/auth/me | Revoked token | 200 logout, then 401 |
