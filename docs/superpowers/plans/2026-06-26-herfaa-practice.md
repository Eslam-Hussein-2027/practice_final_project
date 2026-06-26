# Herfaa Practice Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the Herfaa skilled-services marketplace (6 use cases: register, login, search/filter providers, admin moderation, booking, wishlist) as a Laravel 13 API + React 19 (JSX) SPA.

**Architecture:** Laravel REST API under `/api/v1` with Sanctum token auth and a `{data, message, errors}` JSON envelope; MySQL database. React 19 SPA in JavaScript/JSX using React Router, React Query (server state), Context (auth), Axios, and Tailwind CSS (Arabic RTL, Cairo font).

**Tech Stack:** PHP 8.5 / Laravel 13 / Sanctum / MySQL · Node 24 / React 19 / Vite 8 / React Router / @tanstack/react-query / Axios / Tailwind CSS.

**Paths:** Backend `backend/herfaa_practice`, Frontend `front/my-app`. Spec: `docs/superpowers/specs/2026-06-26-herfaa-practice-design.md`.

**Conventions:**
- All backend commands run from `backend/herfaa_practice`. All frontend commands from `front/my-app`.
- Tests run on sqlite `:memory:` (phpunit.xml), app runs on MySQL.
- Commit after every green task. Use short conventional-commit messages.

---

## Phase A — Backend Foundation

### Task A1: Install API scaffolding (Sanctum + api routes) and configure MySQL

**Files:**
- Modify: `backend/herfaa_practice/.env`
- Modify: `backend/herfaa_practice/bootstrap/app.php`
- Create (by artisan): `routes/api.php`, sanctum config/migration

- [ ] **Step 1: Install API + Sanctum**

Run from `backend/herfaa_practice`:
```bash
php artisan install:api --no-interaction
```
Expected: creates `routes/api.php`, publishes Sanctum config + `personal_access_tokens` migration, adds `HasApiTokens` hint. If it prompts to run migrations, answer no (we configure DB first).

- [ ] **Step 2: Point `.env` at MySQL**

Edit `.env` — replace the `DB_*` block with:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=herfaa_practice
DB_USERNAME=root
DB_PASSWORD=
```
Also set:
```
APP_URL=http://localhost:8000
APP_NAME=Herfaa
```

- [ ] **Step 3: Create the database**

Run:
```bash
php -r "new PDO('mysql:host=127.0.0.1', 'root', '')->exec('CREATE DATABASE IF NOT EXISTS herfaa_practice CHARACTER SET utf8mb4');" && echo "db ready"
```
Expected: `db ready`. If this fails, MySQL isn't running — start it (XAMPP/Laragon) and retry.

- [ ] **Step 4: Confirm API route group is registered**

Open `bootstrap/app.php`. Ensure `withRouting(...)` includes `api: __DIR__.'/../routes/api.php'` and `apiPrefix: 'api'`. `install:api` normally adds this. Confirm the file references `routes/api.php`.

- [ ] **Step 5: Smoke-test boot**

Run:
```bash
php artisan route:list --path=api 2>&1 | head -20
```
Expected: lists at least the sanctum/user route without error.

- [ ] **Step 6: Commit**

```bash
git add -A && git commit -m "chore(api): install sanctum + api routes, configure mysql"
```

---

### Task A2: API response envelope trait + role middleware

**Files:**
- Create: `app/Http/Concerns/ApiResponse.php`
- Create: `app/Http/Middleware/EnsureRole.php`
- Modify: `bootstrap/app.php` (register `role` alias + force JSON for api)
- Test: `tests/Unit/ApiResponseTest.php`

- [ ] **Step 1: Write failing test**

`tests/Unit/ApiResponseTest.php`:
```php
<?php

namespace Tests\Unit;

use App\Http\Concerns\ApiResponse;
use PHPUnit\Framework\TestCase;

class ApiResponseTest extends TestCase
{
    use ApiResponse;

    public function test_success_envelope_shape(): void
    {
        $res = $this->success(['id' => 1], 'ok', 201);
        $this->assertSame(201, $res->getStatusCode());
        $payload = $res->getData(true);
        $this->assertSame(['id' => 1], $payload['data']);
        $this->assertSame('ok', $payload['message']);
        $this->assertNull($payload['errors']);
    }

    public function test_error_envelope_shape(): void
    {
        $res = $this->error('bad', 422, ['email' => ['taken']]);
        $this->assertSame(422, $res->getStatusCode());
        $payload = $res->getData(true);
        $this->assertNull($payload['data']);
        $this->assertSame('bad', $payload['message']);
        $this->assertSame(['email' => ['taken']], $payload['errors']);
    }
}
```

- [ ] **Step 2: Run test (fails — class missing)**

```bash
php artisan test --filter=ApiResponseTest
```
Expected: FAIL (class `App\Http\Concerns\ApiResponse` not found).

- [ ] **Step 3: Implement trait**

`app/Http/Concerns/ApiResponse.php`:
```php
<?php

namespace App\Http\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

trait ApiResponse
{
    protected function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'message' => $message,
            'errors' => null,
        ], $status);
    }

    protected function error(string $message, int $status = 400, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'data' => null,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }

    protected function paginated(LengthAwarePaginator $paginator, mixed $items, ?string $message = null): JsonResponse
    {
        return response()->json([
            'data' => [
                'items' => $items,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ],
            'message' => $message,
            'errors' => null,
        ]);
    }
}
```

- [ ] **Step 4: Run test (passes)**

```bash
php artisan test --filter=ApiResponseTest
```
Expected: PASS (2 tests).

- [ ] **Step 5: Implement role middleware**

`app/Http/Middleware/EnsureRole.php`:
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'data' => null,
                'message' => 'This action is unauthorized.',
                'errors' => null,
            ], 403);
        }

        return $next($request);
    }
}
```

- [ ] **Step 6: Register middleware alias + force JSON**

In `bootstrap/app.php`, inside `->withMiddleware(function (Middleware $middleware) {`:
```php
$middleware->alias([
    'role' => \App\Http\Middleware\EnsureRole::class,
]);
```
Ensure the app's exception handler returns JSON for `api/*` (Laravel 13 returns JSON automatically when `Accept: application/json`; our axios sets that header, so no extra config needed).

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat(api): add response envelope trait and role middleware"
```

---

## Phase B — Domain Schema, Models, Factories

### Task B1: Users table extension + role/status enums

**Files:**
- Create: `app/Enums/UserRole.php`, `app/Enums/UserStatus.php`
- Create: `database/migrations/xxxx_extend_users_table.php`
- Modify: `app/Models/User.php`
- Modify: `database/factories/UserFactory.php`

- [ ] **Step 1: Create enums**

`app/Enums/UserRole.php`:
```php
<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Provider = 'provider';
    case Admin = 'admin';
}
```

`app/Enums/UserStatus.php`:
```php
<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
```

- [ ] **Step 2: Migration to extend users**

```bash
php artisan make:migration extend_users_table
```
Fill the created file's `up()`:
```php
Schema::table('users', function (Blueprint $table) {
    $table->string('phone')->nullable()->unique()->after('email');
    $table->string('role')->default('customer')->after('password');
    $table->string('status')->default('active')->after('role');
    $table->string('city')->nullable()->after('status');
});
```
`down()`:
```php
Schema::table('users', function (Blueprint $table) {
    $table->dropColumn(['phone', 'role', 'status', 'city']);
});
```

- [ ] **Step 3: Update User model**

`app/Models/User.php` — add to the class: `HasApiTokens` trait (import `Laravel\Sanctum\HasApiTokens`), and:
```php
protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'status', 'city'];

protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'role' => \App\Enums\UserRole::class,
        'status' => \App\Enums\UserStatus::class,
    ];
}

public function providerProfile()
{
    return $this->hasOne(\App\Models\ProviderProfile::class);
}

public function bookings()
{
    return $this->hasMany(\App\Models\Booking::class, 'customer_id');
}

public function wishlists()
{
    return $this->hasMany(\App\Models\Wishlist::class, 'customer_id');
}
```

- [ ] **Step 4: Update UserFactory**

`database/factories/UserFactory.php` — set defaults in `definition()`:
```php
return [
    'name' => fake()->name(),
    'email' => fake()->unique()->safeEmail(),
    'phone' => fake()->unique()->numerify('09########'),
    'email_verified_at' => now(),
    'password' => static::$password ??= Hash::make('password'),
    'role' => 'customer',
    'status' => 'active',
    'city' => fake()->city(),
    'remember_token' => Str::random(10),
];
```
Add state helpers:
```php
public function provider(): static
{
    return $this->state(fn () => ['role' => 'provider']);
}

public function admin(): static
{
    return $this->state(fn () => ['role' => 'admin']);
}

public function suspended(): static
{
    return $this->state(fn () => ['status' => 'suspended']);
}
```

- [ ] **Step 5: Run migrations on sqlite memory (verify)**

```bash
php artisan test --filter=ApiResponseTest
```
Expected: still PASS (this confirms migrations don't break the test DB boot).

- [ ] **Step 6: Commit**

```bash
git add -A && git commit -m "feat(db): extend users with role/status/phone/city + enums"
```

---

### Task B2: Categories, provider_profiles, bookings, wishlists tables + models + factories

**Files:**
- Create migrations: `create_categories_table`, `create_provider_profiles_table`, `create_bookings_table`, `create_wishlists_table`
- Create models: `Category`, `ProviderProfile`, `Booking`, `Wishlist`
- Create enums: `ProviderStatus`, `BookingStatus`
- Create factories: `CategoryFactory`, `ProviderProfileFactory`, `BookingFactory`

- [ ] **Step 1: Create enums**

`app/Enums/ProviderStatus.php`:
```php
<?php

namespace App\Enums;

enum ProviderStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
```

`app/Enums/BookingStatus.php`:
```php
<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
```

- [ ] **Step 2: Migrations**

Create with `php artisan make:migration create_categories_table` etc., then fill `up()`:

categories:
```php
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
    $table->timestamps();
});
```
provider_profiles:
```php
Schema::create('provider_profiles', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
    $table->foreignId('category_id')->constrained()->cascadeOnDelete();
    $table->string('city')->nullable();
    $table->string('headline')->nullable();
    $table->text('bio')->nullable();
    $table->string('status')->default('pending');
    $table->decimal('rating_avg', 3, 2)->default(0);
    $table->unsignedInteger('rating_count')->default(0);
    $table->timestamps();
});
```
bookings:
```php
Schema::create('bookings', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
    $table->text('service_description');
    $table->date('preferred_date')->nullable();
    $table->string('status')->default('pending');
    $table->timestamps();
});
```
wishlists:
```php
Schema::create('wishlists', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
    $table->timestamps();
    $table->unique(['customer_id', 'provider_profile_id']);
});
```

- [ ] **Step 3: Models**

`app/Models/Category.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function providers()
    {
        return $this->hasMany(ProviderProfile::class);
    }
}
```

`app/Models/ProviderProfile.php`:
```php
<?php

namespace App\Models;

use App\Enums\ProviderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderProfile extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'category_id', 'city', 'headline', 'bio', 'status', 'rating_avg', 'rating_count'];

    protected function casts(): array
    {
        return ['status' => ProviderStatus::class, 'rating_avg' => 'decimal:2'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
```

`app/Models/Booking.php`:
```php
<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = ['customer_id', 'provider_profile_id', 'service_description', 'preferred_date', 'status'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'preferred_date' => 'date'];
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function providerProfile()
    {
        return $this->belongsTo(ProviderProfile::class);
    }
}
```

`app/Models/Wishlist.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    protected $fillable = ['customer_id', 'provider_profile_id'];

    public function providerProfile()
    {
        return $this->belongsTo(ProviderProfile::class);
    }
}
```

- [ ] **Step 4: Factories**

`database/factories/CategoryFactory.php`:
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();
        return ['name' => ucfirst($name), 'slug' => Str::slug($name)];
    }
}
```

`database/factories/ProviderProfileFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->provider(),
            'category_id' => Category::factory(),
            'city' => fake()->city(),
            'headline' => fake()->sentence(3),
            'bio' => fake()->paragraph(),
            'status' => 'pending',
            'rating_avg' => fake()->randomFloat(2, 3, 5),
            'rating_count' => fake()->numberBetween(1, 40),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => 'approved']);
    }
}
```

`database/factories/BookingFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => User::factory(),
            'provider_profile_id' => ProviderProfile::factory()->approved(),
            'service_description' => fake()->sentence(),
            'preferred_date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'status' => 'pending',
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => 'accepted']);
    }
}
```
Add `use HasFactory;` to each model if not present (done above).

- [ ] **Step 5: Verify migrations boot**

```bash
php artisan test --filter=ApiResponseTest
```
Expected: PASS (migrations apply cleanly on sqlite memory).

- [ ] **Step 6: Commit**

```bash
git add -A && git commit -m "feat(db): categories/provider_profiles/bookings/wishlists schema + models + factories"
```

---

## Phase C — UC1/UC2 Auth

### Task C1: Registration

**Files:**
- Create: `app/Http/Requests/RegisterRequest.php`
- Create: `app/Http/Controllers/Api/AuthController.php`
- Create: `app/Http/Resources/UserResource.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/AuthTest.php`

- [ ] **Step 1: Write failing tests**

`tests/Feature/AuthTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register(): void
    {
        $res = $this->postJson('/api/v1/register', [
            'name' => 'Ali',
            'email' => 'ali@example.com',
            'phone' => '0911111111',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'customer',
            'city' => 'Tripoli',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.user.email', 'ali@example.com')
            ->assertJsonPath('data.user.role', 'customer');
        $this->assertNotNull($res->json('data.token'));
        $this->assertDatabaseHas('users', ['email' => 'ali@example.com', 'role' => 'customer']);
    }

    public function test_provider_registration_creates_pending_profile(): void
    {
        $category = Category::factory()->create();

        $res = $this->postJson('/api/v1/register', [
            'name' => 'Pro',
            'email' => 'pro@example.com',
            'phone' => '0922222222',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'provider',
            'city' => 'Benghazi',
            'category_id' => $category->id,
            'headline' => 'Master plumber',
        ]);

        $res->assertCreated();
        $user = User::where('email', 'pro@example.com')->first();
        $this->assertDatabaseHas('provider_profiles', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'status' => 'pending',
        ]);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dupe@example.com']);

        $this->postJson('/api/v1/register', [
            'name' => 'X',
            'email' => 'dupe@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'customer',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
```

- [ ] **Step 2: Run (fails — route missing)**

```bash
php artisan test --filter=AuthTest
```
Expected: FAIL (404 / route not defined).

- [ ] **Step 3: UserResource**

`app/Http/Resources/UserResource.php`:
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'status' => $this->status->value,
            'city' => $this->city,
            'provider_profile_id' => $this->whenLoaded('providerProfile', fn () => $this->providerProfile?->id),
        ];
    }
}
```

- [ ] **Step 4: RegisterRequest**

`app/Http/Requests/RegisterRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', Rule::in(['customer', 'provider'])],
            'city' => ['nullable', 'string', 'max:120'],
            'category_id' => ['required_if:role,provider', 'exists:categories,id'],
            'headline' => ['nullable', 'string', 'max:255'],
        ];
    }
}
```

- [ ] **Step 5: AuthController@register**

`app/Http/Controllers/Api/AuthController.php`:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => $data['role'],
                'status' => 'active',
                'city' => $data['city'] ?? null,
                'email_verified_at' => now(),
            ]);

            if ($data['role'] === 'provider') {
                ProviderProfile::create([
                    'user_id' => $user->id,
                    'category_id' => $data['category_id'],
                    'city' => $data['city'] ?? null,
                    'headline' => $data['headline'] ?? null,
                    'status' => 'pending',
                ]);
            }

            return $user;
        });

        $user->load('providerProfile');
        $token = $user->createToken('spa')->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Registered successfully.', 201);
    }
}
```

- [ ] **Step 6: Route**

In `routes/api.php`:
```php
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
});
```

- [ ] **Step 7: Run (passes)**

```bash
php artisan test --filter=AuthTest
```
Expected: PASS (3 tests).

- [ ] **Step 8: Commit**

```bash
git add -A && git commit -m "feat(auth): registration (UC1) with provider pending profile"
```

---

### Task C2: Login (email-or-phone, suspended blocked), logout, me

**Files:**
- Create: `app/Http/Requests/LoginRequest.php`
- Modify: `app/Http/Controllers/Api/AuthController.php`
- Modify: `routes/api.php`
- Test: append to `tests/Feature/AuthTest.php`

- [ ] **Step 1: Add failing tests**

Append to `AuthTest`:
```php
public function test_user_can_login_with_email(): void
{
    User::factory()->create(['email' => 'me@example.com']);

    $this->postJson('/api/v1/login', ['login' => 'me@example.com', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.user.email', 'me@example.com')
        ->assertJsonStructure(['data' => ['token']]);
}

public function test_user_can_login_with_phone(): void
{
    User::factory()->create(['phone' => '0933333333']);

    $this->postJson('/api/v1/login', ['login' => '0933333333', 'password' => 'password'])
        ->assertOk();
}

public function test_login_fails_with_bad_password(): void
{
    User::factory()->create(['email' => 'me@example.com']);

    $this->postJson('/api/v1/login', ['login' => 'me@example.com', 'password' => 'wrong'])
        ->assertStatus(422);
}

public function test_suspended_user_cannot_login(): void
{
    User::factory()->suspended()->create(['email' => 'banned@example.com']);

    $this->postJson('/api/v1/login', ['login' => 'banned@example.com', 'password' => 'password'])
        ->assertStatus(403);
}

public function test_me_requires_auth(): void
{
    $this->getJson('/api/v1/me')->assertStatus(401);
}
```

- [ ] **Step 2: Run (fails)**

```bash
php artisan test --filter=AuthTest
```
Expected: new tests FAIL (login route missing).

- [ ] **Step 3: LoginRequest**

`app/Http/Requests/LoginRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }
}
```

- [ ] **Step 4: AuthController login/logout/me**

Add to `AuthController` (imports: `App\Http\Requests\LoginRequest`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\Hash`, `Illuminate\Validation\ValidationException`):
```php
public function login(LoginRequest $request)
{
    $data = $request->validated();
    $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

    $user = User::where($field, $data['login'])->first();

    if (! $user || ! Hash::check($data['password'], $user->password)) {
        throw ValidationException::withMessages(['login' => ['These credentials do not match our records.']]);
    }

    if ($user->status->value === 'suspended') {
        return $this->error('Your account has been suspended.', 403);
    }

    $user->load('providerProfile');
    $token = $user->createToken('spa')->plainTextToken;

    return $this->success([
        'user' => new UserResource($user),
        'token' => $token,
    ], 'Logged in.');
}

public function logout(Request $request)
{
    $request->user()->currentAccessToken()->delete();

    return $this->success(null, 'Logged out.');
}

public function me(Request $request)
{
    $user = $request->user()->load('providerProfile');

    return $this->success(['user' => new UserResource($user)]);
}
```

- [ ] **Step 5: Routes**

Update `routes/api.php` v1 group:
```php
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
});
```

- [ ] **Step 6: Run (passes)**

```bash
php artisan test --filter=AuthTest
```
Expected: PASS (all AuthTest).

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat(auth): login (email-or-phone, suspended blocked), logout, me (UC2)"
```

---

## Phase D — UC3 Providers & Search

### Task D1: Categories endpoint + ProviderProfile resource

**Files:**
- Create: `app/Http/Controllers/Api/CategoryController.php`
- Create: `app/Http/Resources/CategoryResource.php`, `app/Http/Resources/ProviderProfileResource.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/ProviderSearchTest.php`

- [ ] **Step 1: Resources**

`app/Http/Resources/CategoryResource.php`:
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray($request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'slug' => $this->slug];
    }
}
```

`app/Http/Resources/ProviderProfileResource.php`:
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProviderProfileResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user?->name,
            'city' => $this->city,
            'headline' => $this->headline,
            'bio' => $this->bio,
            'status' => $this->status->value,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => $this->rating_count,
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
```

- [ ] **Step 2: CategoryController + route**

`app/Http/Controllers/Api/CategoryController.php`:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    use ApiResponse;

    public function index()
    {
        return $this->success(CategoryResource::collection(Category::orderBy('name')->get()));
    }
}
```
Route (public, inside v1 group): `Route::get('categories', [CategoryController::class, 'index']);`

- [ ] **Step 3: Commit**

```bash
git add -A && git commit -m "feat(providers): categories endpoint + resources"
```

---

### Task D2: Provider search/filter + show

**Files:**
- Create: `app/Services/ProviderSearchService.php`
- Create: `app/Http/Requests/ProviderSearchRequest.php`
- Create: `app/Http/Controllers/Api/ProviderController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/ProviderSearchTest.php`

- [ ] **Step 1: Write failing tests**

`tests/Feature/ProviderSearchTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_only_approved_providers(): void
    {
        ProviderProfile::factory()->approved()->create();
        ProviderProfile::factory()->create(); // pending

        $res = $this->getJson('/api/v1/providers');

        $res->assertOk();
        $this->assertCount(1, $res->json('data.items'));
    }

    public function test_filter_by_category_and_city_and_min_rating(): void
    {
        $cat = Category::factory()->create();
        ProviderProfile::factory()->approved()->create(['category_id' => $cat->id, 'city' => 'Tripoli', 'rating_avg' => 4.8]);
        ProviderProfile::factory()->approved()->create(['city' => 'Tripoli', 'rating_avg' => 2.0]);
        ProviderProfile::factory()->approved()->create(['city' => 'Benghazi']);

        $res = $this->getJson("/api/v1/providers?category_id={$cat->id}&city=Tripoli&min_rating=4");

        $res->assertOk();
        $items = $res->json('data.items');
        $this->assertCount(1, $items);
        $this->assertSame('Tripoli', $items[0]['city']);
    }

    public function test_show_returns_approved_profile(): void
    {
        $p = ProviderProfile::factory()->approved()->create();
        $this->getJson("/api/v1/providers/{$p->id}")->assertOk()->assertJsonPath('data.id', $p->id);
    }

    public function test_show_404_for_pending_profile(): void
    {
        $p = ProviderProfile::factory()->create();
        $this->getJson("/api/v1/providers/{$p->id}")->assertStatus(404);
    }
}
```

- [ ] **Step 2: Run (fails)**

```bash
php artisan test --filter=ProviderSearchTest
```
Expected: FAIL (route missing).

- [ ] **Step 3: ProviderSearchRequest**

`app/Http/Requests/ProviderSearchRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProviderSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'city' => ['nullable', 'string', 'max:120'],
            'min_rating' => ['nullable', 'numeric', 'between:0,5'],
            'sort' => ['nullable', Rule::in(['rating', 'newest'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
```

- [ ] **Step 4: ProviderSearchService**

`app/Services/ProviderSearchService.php`:
```php
<?php

namespace App\Services;

use App\Models\ProviderProfile;
use Illuminate\Pagination\LengthAwarePaginator;

class ProviderSearchService
{
    public function search(array $filters): LengthAwarePaginator
    {
        $query = ProviderProfile::query()
            ->with(['user', 'category'])
            ->where('status', 'approved')
            ->whereHas('user', fn ($q) => $q->where('status', 'active'));

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('headline', 'like', $term)
                    ->orWhere('bio', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        if (isset($filters['min_rating'])) {
            $query->where('rating_avg', '>=', $filters['min_rating']);
        }

        match ($filters['sort'] ?? 'rating') {
            'newest' => $query->latest(),
            default => $query->orderByDesc('rating_avg'),
        };

        return $query->paginate(9);
    }
}
```

- [ ] **Step 5: ProviderController**

`app/Http/Controllers/Api/ProviderController.php`:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderSearchRequest;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use App\Services\ProviderSearchService;

class ProviderController extends Controller
{
    use ApiResponse;

    public function index(ProviderSearchRequest $request, ProviderSearchService $service)
    {
        $paginator = $service->search($request->validated());

        return $this->paginated($paginator, ProviderProfileResource::collection($paginator->items()));
    }

    public function show(ProviderProfile $provider)
    {
        abort_unless($provider->status->value === 'approved', 404);
        $provider->load(['user', 'category']);

        return $this->success(new ProviderProfileResource($provider));
    }
}
```

- [ ] **Step 6: Routes (public)**

```php
Route::get('providers', [ProviderController::class, 'index']);
Route::get('providers/{provider}', [ProviderController::class, 'show']);
```

- [ ] **Step 7: Run (passes)**

```bash
php artisan test --filter=ProviderSearchTest
```
Expected: PASS (4 tests).

- [ ] **Step 8: Commit**

```bash
git add -A && git commit -m "feat(search): provider search/filter + show (UC3)"
```

---

## Phase E — UC4 Admin Moderation

### Task E1: Admin provider approval/rejection + user suspend/activate

**Files:**
- Create: `app/Http/Controllers/Api/Admin/AdminProviderController.php`, `app/Http/Controllers/Api/Admin/AdminUserController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/AdminTest.php`

- [ ] **Step 1: Write failing tests**

`tests/Feature/AdminTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_pending_providers(): void
    {
        ProviderProfile::factory()->create(); // pending
        ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $res = $this->getJson('/api/v1/admin/providers?status=pending');
        $res->assertOk();
        $this->assertCount(1, $res->json('data.items'));
    }

    public function test_admin_can_approve_provider(): void
    {
        $p = ProviderProfile::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/providers/{$p->id}/approve")->assertOk();
        $this->assertDatabaseHas('provider_profiles', ['id' => $p->id, 'status' => 'approved']);
    }

    public function test_admin_can_reject_provider(): void
    {
        $p = ProviderProfile::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/providers/{$p->id}/reject")->assertOk();
        $this->assertDatabaseHas('provider_profiles', ['id' => $p->id, 'status' => 'rejected']);
    }

    public function test_non_admin_is_forbidden(): void
    {
        $p = ProviderProfile::factory()->create();
        Sanctum::actingAs(User::factory()->create()); // customer

        $this->patchJson("/api/v1/admin/providers/{$p->id}/approve")->assertStatus(403);
    }

    public function test_admin_can_suspend_and_activate_user(): void
    {
        $target = User::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/users/{$target->id}/suspend")->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'suspended']);

        $this->patchJson("/api/v1/admin/users/{$target->id}/activate")->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active']);
    }
}
```

- [ ] **Step 2: Run (fails)**

```bash
php artisan test --filter=AdminTest
```
Expected: FAIL.

- [ ] **Step 3: AdminProviderController**

`app/Http/Controllers/Api/Admin/AdminProviderController.php`:
```php
<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderSearchRequest;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;

class AdminProviderController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $paginator = ProviderProfile::with(['user', 'category'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10);

        return $this->paginated($paginator, ProviderProfileResource::collection($paginator->items()));
    }

    public function approve(ProviderProfile $provider)
    {
        $provider->update(['status' => 'approved']);

        return $this->success(new ProviderProfileResource($provider->load(['user', 'category'])), 'Provider approved.');
    }

    public function reject(ProviderProfile $provider)
    {
        $provider->update(['status' => 'rejected']);

        return $this->success(new ProviderProfileResource($provider->load(['user', 'category'])), 'Provider rejected.');
    }
}
```

- [ ] **Step 4: AdminUserController**

`app/Http/Controllers/Api/Admin/AdminUserController.php`:
```php
<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;

class AdminUserController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $paginator = User::latest()->paginate(15);

        return $this->paginated($paginator, UserResource::collection($paginator->items()));
    }

    public function suspend(User $user)
    {
        $user->update(['status' => 'suspended']);

        return $this->success(new UserResource($user), 'User suspended.');
    }

    public function activate(User $user)
    {
        $user->update(['status' => 'active']);

        return $this->success(new UserResource($user), 'User activated.');
    }
}
```

- [ ] **Step 5: Routes**

In `routes/api.php`, add inside an authenticated admin group:
```php
use App\Http\Controllers\Api\Admin\AdminProviderController;
use App\Http\Controllers\Api\Admin\AdminUserController;

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('providers', [AdminProviderController::class, 'index']);
    Route::patch('providers/{provider}/approve', [AdminProviderController::class, 'approve']);
    Route::patch('providers/{provider}/reject', [AdminProviderController::class, 'reject']);
    Route::get('users', [AdminUserController::class, 'index']);
    Route::patch('users/{user}/suspend', [AdminUserController::class, 'suspend']);
    Route::patch('users/{user}/activate', [AdminUserController::class, 'activate']);
});
```

- [ ] **Step 6: Run (passes)**

```bash
php artisan test --filter=AdminTest
```
Expected: PASS (5 tests).

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat(admin): provider moderation + user suspend/activate (UC4)"
```

---

## Phase F — UC5 Bookings

### Task F1: BookingPolicy + BookingService state machine

**Files:**
- Create: `app/Services/BookingService.php`
- Create: `app/Policies/BookingPolicy.php`
- Test: covered via feature tests in F2

- [ ] **Step 1: BookingService**

`app/Services/BookingService.php`:
```php
<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** @var array<string, string[]> */
    private array $transitions = [
        'pending' => ['accepted', 'rejected', 'cancelled'],
        'accepted' => ['cancelled'],
    ];

    public function transition(Booking $booking, string $to): Booking
    {
        $from = $booking->status->value;
        $allowed = $this->transitions[$from] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot change booking from {$from} to {$to}."],
            ]);
        }

        $booking->update(['status' => $to]);

        return $booking;
    }
}
```

- [ ] **Step 2: BookingPolicy**

`app/Policies/BookingPolicy.php`:
```php
<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id
            || $booking->providerProfile?->user_id === $user->id;
    }

    public function manageAsProvider(User $user, Booking $booking): bool
    {
        return $booking->providerProfile?->user_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id;
    }
}
```

- [ ] **Step 3: Commit**

```bash
git add -A && git commit -m "feat(bookings): booking service state machine + policy"
```

---

### Task F2: Booking endpoints (create, index, accept/reject/cancel)

**Files:**
- Create: `app/Http/Requests/StoreBookingRequest.php`
- Create: `app/Http/Resources/BookingResource.php`
- Create: `app/Http/Controllers/Api/BookingController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/BookingTest.php`

- [ ] **Step 1: Write failing tests**

`tests/Feature/BookingTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_pending_booking(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->create());

        $res = $this->postJson('/api/v1/bookings', [
            'provider_profile_id' => $provider->id,
            'service_description' => 'Fix my sink',
            'preferred_date' => now()->addWeek()->toDateString(),
        ]);

        $res->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('bookings', ['provider_profile_id' => $provider->id, 'status' => 'pending']);
    }

    public function test_cannot_book_unapproved_provider(): void
    {
        $provider = ProviderProfile::factory()->create(); // pending
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/bookings', [
            'provider_profile_id' => $provider->id,
            'service_description' => 'x',
        ])->assertStatus(422);
    }

    public function test_provider_can_accept_then_not_re_reject(): void
    {
        $providerUser = User::factory()->provider()->create();
        $profile = ProviderProfile::factory()->approved()->create(['user_id' => $providerUser->id]);
        $booking = Booking::factory()->create(['provider_profile_id' => $profile->id]);

        Sanctum::actingAs($providerUser);
        $this->patchJson("/api/v1/bookings/{$booking->id}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->patchJson("/api/v1/bookings/{$booking->id}/reject")->assertStatus(422);
    }

    public function test_customer_can_cancel_own_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create(['customer_id' => $customer->id]);

        Sanctum::actingAs($customer);
        $this->patchJson("/api/v1/bookings/{$booking->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_provider_cannot_accept_other_providers_booking(): void
    {
        $booking = Booking::factory()->create();
        Sanctum::actingAs(User::factory()->provider()->create());

        $this->patchJson("/api/v1/bookings/{$booking->id}/accept")->assertStatus(403);
    }

    public function test_index_is_role_aware(): void
    {
        $customer = User::factory()->create();
        Booking::factory()->create(['customer_id' => $customer->id]);
        Booking::factory()->create(); // someone else

        Sanctum::actingAs($customer);
        $res = $this->getJson('/api/v1/bookings');
        $res->assertOk();
        $this->assertCount(1, $res->json('data'));
    }
}
```

- [ ] **Step 2: Run (fails)**

```bash
php artisan test --filter=BookingTest
```
Expected: FAIL.

- [ ] **Step 3: StoreBookingRequest**

`app/Http/Requests/StoreBookingRequest.php`:
```php
<?php

namespace App\Http\Requests;

use App\Models\ProviderProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider_profile_id' => ['required', 'exists:provider_profiles,id'],
            'service_description' => ['required', 'string', 'max:1000'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $provider = ProviderProfile::find($this->input('provider_profile_id'));
            if ($provider && $provider->status->value !== 'approved') {
                $validator->errors()->add('provider_profile_id', 'This provider is not available for booking.');
            }
        });
    }
}
```

- [ ] **Step 4: BookingResource**

`app/Http/Resources/BookingResource.php`:
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'service_description' => $this->service_description,
            'preferred_date' => $this->preferred_date?->toDateString(),
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toDateTimeString(),
            'customer' => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
            ],
            'provider' => [
                'id' => $this->providerProfile?->id,
                'name' => $this->providerProfile?->user?->name,
                'headline' => $this->providerProfile?->headline,
            ],
        ];
    }
}
```

- [ ] **Step 5: BookingController**

`app/Http/Controllers/Api/BookingController.php`:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    use ApiResponse;

    public function __construct(private BookingService $bookings) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Booking::with(['customer', 'providerProfile.user'])->latest();

        if ($user->role->value === 'provider') {
            $query->whereHas('providerProfile', fn ($q) => $q->where('user_id', $user->id));
        } else {
            $query->where('customer_id', $user->id);
        }

        return $this->success(BookingResource::collection($query->get()));
    }

    public function store(StoreBookingRequest $request)
    {
        $booking = Booking::create([
            'customer_id' => $request->user()->id,
            'provider_profile_id' => $request->validated('provider_profile_id'),
            'service_description' => $request->validated('service_description'),
            'preferred_date' => $request->validated('preferred_date'),
            'status' => 'pending',
        ]);

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking requested.', 201);
    }

    public function accept(Booking $booking)
    {
        $this->authorize('manageAsProvider', $booking);
        $this->bookings->transition($booking, 'accepted');

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking accepted.');
    }

    public function reject(Booking $booking)
    {
        $this->authorize('manageAsProvider', $booking);
        $this->bookings->transition($booking, 'rejected');

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking rejected.');
    }

    public function cancel(Booking $booking)
    {
        $this->authorize('cancel', $booking);
        $this->bookings->transition($booking, 'cancelled');

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking cancelled.');
    }
}
```
> Note: `$this->authorize()` requires the controller to use `AuthorizesRequests`. Laravel 13's base `App\Http\Controllers\Controller` may not include it. In Step 6 ensure the base controller uses the trait.

- [ ] **Step 6: Ensure base controller authorizes**

`app/Http/Controllers/Controller.php`:
```php
<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;
}
```

- [ ] **Step 7: Routes (customer creates; provider/customer manage)**

```php
Route::middleware('auth:sanctum')->group(function () {
    Route::get('bookings', [BookingController::class, 'index']);
    Route::post('bookings', [BookingController::class, 'store'])->middleware('role:customer');
    Route::patch('bookings/{booking}/accept', [BookingController::class, 'accept']);
    Route::patch('bookings/{booking}/reject', [BookingController::class, 'reject']);
    Route::patch('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
});
```

- [ ] **Step 8: Run (passes)**

```bash
php artisan test --filter=BookingTest
```
Expected: PASS (6 tests).

- [ ] **Step 9: Commit**

```bash
git add -A && git commit -m "feat(bookings): create + accept/reject/cancel with policy (UC5)"
```

---

## Phase G — UC6 Wishlist

### Task G1: Wishlist endpoints

**Files:**
- Create: `app/Http/Controllers/Api/WishlistController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/WishlistTest.php`

- [ ] **Step 1: Write failing tests**

`tests/Feature/WishlistTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_to_wishlist(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertCreated();
        $this->assertDatabaseCount('wishlists', 1);
    }

    public function test_duplicate_add_is_idempotent(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertCreated();
        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertSuccessful();
        $this->assertDatabaseCount('wishlists', 1);
    }

    public function test_customer_can_list_and_remove(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id]);

        $this->getJson('/api/v1/wishlist')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/wishlist/{$provider->id}")->assertOk();
        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_non_customer_forbidden(): void
    {
        $provider = ProviderProfile::factory()->approved()->create();
        Sanctum::actingAs(User::factory()->provider()->create());

        $this->postJson('/api/v1/wishlist', ['provider_profile_id' => $provider->id])->assertStatus(403);
    }
}
```

- [ ] **Step 2: Run (fails)**

```bash
php artisan test --filter=WishlistTest
```
Expected: FAIL.

- [ ] **Step 3: WishlistController**

`app/Http/Controllers/Api/WishlistController.php`:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $providers = ProviderProfile::with(['user', 'category'])
            ->whereIn('id', $request->user()->wishlists()->pluck('provider_profile_id'))
            ->get();

        return $this->success(ProviderProfileResource::collection($providers));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['provider_profile_id' => ['required', 'exists:provider_profiles,id']]);

        $existed = Wishlist::where('customer_id', $request->user()->id)
            ->where('provider_profile_id', $data['provider_profile_id'])
            ->exists();

        Wishlist::firstOrCreate([
            'customer_id' => $request->user()->id,
            'provider_profile_id' => $data['provider_profile_id'],
        ]);

        return $this->success(null, $existed ? 'Already in wishlist.' : 'Added to wishlist.', $existed ? 200 : 201);
    }

    public function destroy(Request $request, ProviderProfile $provider)
    {
        Wishlist::where('customer_id', $request->user()->id)
            ->where('provider_profile_id', $provider->id)
            ->delete();

        return $this->success(null, 'Removed from wishlist.');
    }
}
```

- [ ] **Step 4: Routes**

```php
Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
    Route::get('wishlist', [WishlistController::class, 'index']);
    Route::post('wishlist', [WishlistController::class, 'store']);
    Route::delete('wishlist/{provider}', [WishlistController::class, 'destroy']);
});
```

- [ ] **Step 5: Run (passes)**

```bash
php artisan test --filter=WishlistTest
```
Expected: PASS (4 tests).

- [ ] **Step 6: Run full suite**

```bash
php artisan test
```
Expected: all green.

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat(wishlist): add/list/remove idempotent (UC6)"
```

---

## Phase H — Seeders, CORS, MySQL migrate

### Task H1: DatabaseSeeder + CORS + migrate to MySQL

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php`
- Create/Modify: `config/cors.php`
- Modify: `bootstrap/app.php` (sanctum stateful not needed for token auth)

- [ ] **Step 1: Seeder**

`database/seeders/DatabaseSeeder.php`:
```php
<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@herfaa.ly', 'phone' => '0900000001', 'password' => Hash::make('password'), 'role' => 'admin', 'status' => 'active', 'city' => 'Tripoli', 'email_verified_at' => now()]);
        $customer = User::create(['name' => 'Ali', 'email' => 'ali@herfaa.ly', 'phone' => '0900000002', 'password' => Hash::make('password'), 'role' => 'customer', 'status' => 'active', 'city' => 'Tripoli', 'email_verified_at' => now()]);

        $names = ['Plumbing', 'Electrical', 'Carpentry', 'Painting', 'AC Repair'];
        $categories = collect($names)->map(fn ($n) => Category::create(['name' => $n, 'slug' => strtolower(str_replace(' ', '-', $n))]));

        foreach (range(1, 8) as $i) {
            $cat = $categories->random();
            $u = User::create(['name' => "Provider {$i}", 'email' => "provider{$i}@herfaa.ly", 'phone' => '09100000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'password' => Hash::make('password'), 'role' => 'provider', 'status' => 'active', 'city' => ['Tripoli', 'Benghazi', 'Misrata'][$i % 3], 'email_verified_at' => now()]);
            ProviderProfile::create(['user_id' => $u->id, 'category_id' => $cat->id, 'city' => $u->city, 'headline' => "{$cat->name} specialist", 'bio' => 'Experienced professional.', 'status' => 'approved', 'rating_avg' => round(3.5 + ($i % 3) * 0.5, 2), 'rating_count' => 5 + $i]);
        }

        // One pending provider for admin moderation demo
        $pending = User::create(['name' => 'Pending Pro', 'email' => 'pending@herfaa.ly', 'phone' => '0911111199', 'password' => Hash::make('password'), 'role' => 'provider', 'status' => 'active', 'city' => 'Tripoli', 'email_verified_at' => now()]);
        ProviderProfile::create(['user_id' => $pending->id, 'category_id' => $categories->first()->id, 'city' => 'Tripoli', 'headline' => 'Awaiting approval', 'status' => 'pending', 'rating_avg' => 0, 'rating_count' => 0]);
    }
}
```

- [ ] **Step 2: CORS (allow any localhost port for dev)**

Ensure `config/cors.php` exists (`php artisan config:publish cors` if missing). Set:
```php
'paths' => ['api/*'],
'allowed_methods' => ['*'],
'allowed_origins' => [],
'allowed_origins_patterns' => ['#^http://localhost(:\d+)?$#', '#^http://127\.0\.0\.1(:\d+)?$#'],
'allowed_headers' => ['*'],
'supports_credentials' => false,
```

- [ ] **Step 3: Migrate + seed MySQL**

```bash
php artisan migrate:fresh --seed
```
Expected: tables created, seeder runs without error.

- [ ] **Step 4: Manual smoke test**

```bash
php artisan serve --host=127.0.0.1 --port=8000 &
sleep 2
curl -s http://127.0.0.1:8000/api/v1/categories | head -c 300
curl -s "http://127.0.0.1:8000/api/v1/providers" | head -c 300
```
Expected: JSON envelopes with category list and provider items. Stop the server after.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "feat(seed): seed data + CORS for local dev"
```

---

## Phase I — Frontend Foundation

### Task I1: Convert template to JS, install deps, Tailwind + RTL

**Files:**
- Delete: `front/my-app/src/App.tsx`, `App.css`, `tsconfig*.json`, `src/main.tsx`, `src/vite-env.d.ts`
- Create: `src/main.jsx`, `src/App.jsx`, `src/index.css`, `vite.config.js`, `jsconfig.json`
- Modify: `index.html`, `package.json`

- [ ] **Step 1: Install dependencies**

```bash
cd ../../front/my-app
npm install react-router-dom @tanstack/react-query axios
npm install -D tailwindcss @tailwindcss/vite
```

- [ ] **Step 2: Remove TS, switch to JS**

```bash
rm -f src/App.tsx src/App.css src/main.tsx src/vite-env.d.ts tsconfig.json tsconfig.app.json tsconfig.node.json vite.config.ts
```

`vite.config.js`:
```js
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  plugins: [react(), tailwindcss()],
})
```

`jsconfig.json`:
```json
{
  "compilerOptions": {
    "jsx": "react-jsx",
    "module": "ESNext",
    "moduleResolution": "Bundler",
    "baseUrl": "."
  },
  "include": ["src"]
}
```

Update `package.json` scripts:
```json
"scripts": {
  "dev": "vite",
  "build": "vite build",
  "preview": "vite preview"
}
```

- [ ] **Step 3: index.html (RTL + Cairo)**

`index.html`:
```html
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;700&display=swap" rel="stylesheet" />
    <title>حِرفة — Herfaa</title>
  </head>
  <body>
    <div id="root"></div>
    <script type="module" src="/src/main.jsx"></script>
  </body>
</html>
```

- [ ] **Step 4: index.css (Tailwind + tokens)**

`src/index.css`:
```css
@import "tailwindcss";

@theme {
  --color-teal: #0f766e;
  --color-teal-dark: #115e59;
  --color-gold: #d97706;
  --color-ink: #1f2933;
  --color-cream: #f1f6f5;
  --font-sans: "Cairo", sans-serif;
}

body {
  font-family: var(--font-sans);
  background: var(--color-cream);
  color: var(--color-ink);
}
```

- [ ] **Step 5: main.jsx (providers)**

`src/main.jsx`:
```jsx
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider } from 'react-router-dom'
import { AuthProvider } from './context/AuthContext.jsx'
import { router } from './router.jsx'
import './index.css'

const queryClient = new QueryClient({
  defaultOptions: { queries: { retry: 1, refetchOnWindowFocus: false } },
})

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <RouterProvider router={router} />
      </AuthProvider>
    </QueryClientProvider>
  </StrictMode>,
)
```

- [ ] **Step 6: Commit** (after router/context exist; if building now, comment out imports). Defer commit to I3.

---

### Task I2: Axios client + API modules + AuthContext

**Files:**
- Create: `src/lib/axios.js`, `src/api/{auth,providers,bookings,wishlist,admin}.js`, `src/context/AuthContext.jsx`
- Create: `.env` (`VITE_API_URL`)

- [ ] **Step 1: `.env`**

`front/my-app/.env`:
```
VITE_API_URL=http://127.0.0.1:8000/api/v1
```

- [ ] **Step 2: axios client**

`src/lib/axios.js`:
```js
import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (res) => res,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token')
      if (!window.location.pathname.startsWith('/login')) {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  },
)

export default api
```

- [ ] **Step 3: API modules**

`src/api/auth.js`:
```js
import api from '../lib/axios'

export const authApi = {
  register: (payload) => api.post('/register', payload).then((r) => r.data.data),
  login: (payload) => api.post('/login', payload).then((r) => r.data.data),
  logout: () => api.post('/logout').then((r) => r.data),
  me: () => api.get('/me').then((r) => r.data.data),
}
```

`src/api/providers.js`:
```js
import api from '../lib/axios'

export const providersApi = {
  categories: () => api.get('/categories').then((r) => r.data.data),
  list: (params) => api.get('/providers', { params }).then((r) => r.data.data), // {items, meta}
  show: (id) => api.get(`/providers/${id}`).then((r) => r.data.data),
}
```

`src/api/bookings.js`:
```js
import api from '../lib/axios'

export const bookingsApi = {
  list: () => api.get('/bookings').then((r) => r.data.data),
  create: (payload) => api.post('/bookings', payload).then((r) => r.data.data),
  accept: (id) => api.patch(`/bookings/${id}/accept`).then((r) => r.data.data),
  reject: (id) => api.patch(`/bookings/${id}/reject`).then((r) => r.data.data),
  cancel: (id) => api.patch(`/bookings/${id}/cancel`).then((r) => r.data.data),
}
```

`src/api/wishlist.js`:
```js
import api from '../lib/axios'

export const wishlistApi = {
  list: () => api.get('/wishlist').then((r) => r.data.data),
  add: (providerId) => api.post('/wishlist', { provider_profile_id: providerId }).then((r) => r.data),
  remove: (providerId) => api.delete(`/wishlist/${providerId}`).then((r) => r.data),
}
```

`src/api/admin.js`:
```js
import api from '../lib/axios'

export const adminApi = {
  providers: (status = 'pending') => api.get('/admin/providers', { params: { status } }).then((r) => r.data.data),
  approve: (id) => api.patch(`/admin/providers/${id}/approve`).then((r) => r.data.data),
  reject: (id) => api.patch(`/admin/providers/${id}/reject`).then((r) => r.data.data),
}
```

- [ ] **Step 4: AuthContext**

`src/context/AuthContext.jsx`:
```jsx
import { createContext, useContext, useEffect, useState } from 'react'
import { authApi } from '../api/auth'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const token = localStorage.getItem('token')
    if (!token) {
      setLoading(false)
      return
    }
    authApi
      .me()
      .then((data) => setUser(data.user))
      .catch(() => localStorage.removeItem('token'))
      .finally(() => setLoading(false))
  }, [])

  const persist = ({ user, token }) => {
    localStorage.setItem('token', token)
    setUser(user)
  }

  const login = async (payload) => {
    const data = await authApi.login(payload)
    persist(data)
    return data.user
  }

  const register = async (payload) => {
    const data = await authApi.register(payload)
    persist(data)
    return data.user
  }

  const logout = async () => {
    try {
      await authApi.logout()
    } catch {
      /* ignore */
    }
    localStorage.removeItem('token')
    setUser(null)
  }

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  return useContext(AuthContext)
}
```

- [ ] **Step 5: Commit deferred to I3.**

---

### Task I3: Router, guards, layouts, UI primitives

**Files:**
- Create: `src/router.jsx`, `src/routes/{GuestRoute,ProtectedRoute}.jsx`
- Create: `src/layouts/{PublicLayout,DashboardLayout,AdminLayout}.jsx`
- Create: `src/components/ui/{Button,Field,Alert,Spinner}.jsx`

- [ ] **Step 1: UI primitives**

`src/components/ui/Button.jsx`:
```jsx
export default function Button({ variant = 'primary', className = '', ...props }) {
  const base = 'inline-flex items-center justify-center rounded-lg px-4 py-2 font-medium transition disabled:opacity-50'
  const variants = {
    primary: 'bg-teal text-white hover:bg-teal-dark',
    gold: 'bg-gold text-white hover:opacity-90',
    ghost: 'bg-transparent text-teal hover:bg-cream',
    danger: 'bg-red-600 text-white hover:bg-red-700',
  }
  return <button className={`${base} ${variants[variant]} ${className}`} {...props} />
}
```

`src/components/ui/Field.jsx`:
```jsx
export default function Field({ label, error, as = 'input', children, ...props }) {
  const Tag = as
  return (
    <label className="block">
      <span className="mb-1 block text-sm font-medium">{label}</span>
      {as === 'select' ? (
        <select className="w-full rounded-lg border border-gray-300 px-3 py-2" {...props}>
          {children}
        </select>
      ) : (
        <Tag className="w-full rounded-lg border border-gray-300 px-3 py-2" {...props} />
      )}
      {error && <span className="mt-1 block text-sm text-red-600">{error}</span>}
    </label>
  )
}
```

`src/components/ui/Alert.jsx`:
```jsx
export default function Alert({ type = 'info', children }) {
  if (!children) return null
  const styles = {
    info: 'bg-teal/10 text-teal-dark',
    error: 'bg-red-50 text-red-700',
    success: 'bg-green-50 text-green-700',
  }
  return <div className={`rounded-lg px-4 py-3 text-sm ${styles[type]}`}>{children}</div>
}
```

`src/components/ui/Spinner.jsx`:
```jsx
export default function Spinner() {
  return <div className="mx-auto my-8 h-8 w-8 animate-spin rounded-full border-4 border-teal border-t-transparent" />
}
```

- [ ] **Step 2: Guards**

`src/routes/ProtectedRoute.jsx`:
```jsx
import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import Spinner from '../components/ui/Spinner'

export default function ProtectedRoute({ roles, children }) {
  const { user, loading } = useAuth()
  if (loading) return <Spinner />
  if (!user) return <Navigate to="/login" replace />
  if (roles && !roles.includes(user.role)) return <Navigate to="/" replace />
  return children
}
```

`src/routes/GuestRoute.jsx`:
```jsx
import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import Spinner from '../components/ui/Spinner'

export default function GuestRoute({ children }) {
  const { user, loading } = useAuth()
  if (loading) return <Spinner />
  if (user) return <Navigate to="/" replace />
  return children
}
```

- [ ] **Step 3: Layouts**

`src/layouts/PublicLayout.jsx`:
```jsx
import { Link, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import Button from '../components/ui/Button'

export default function PublicLayout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  const onLogout = async () => {
    await logout()
    navigate('/')
  }

  return (
    <div className="min-h-screen">
      <header className="bg-white shadow">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
          <Link to="/" className="text-xl font-bold text-teal">حِرفة</Link>
          <nav className="flex items-center gap-3 text-sm">
            <Link to="/search">ابحث</Link>
            {user?.role === 'customer' && <><Link to="/bookings">طلباتي</Link><Link to="/wishlist">المفضّلة</Link></>}
            {user?.role === 'provider' && <Link to="/provider/bookings">الطلبات الواردة</Link>}
            {user?.role === 'admin' && <Link to="/admin/providers">لوحة الإدارة</Link>}
            {user ? (
              <Button variant="ghost" onClick={onLogout}>خروج</Button>
            ) : (
              <><Link to="/login">دخول</Link><Link to="/register"><Button>حساب جديد</Button></Link></>
            )}
          </nav>
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-6">
        <Outlet />
      </main>
    </div>
  )
}
```
> `DashboardLayout` and `AdminLayout` can reuse `PublicLayout` for this scope — to keep it simple, the provider/admin pages render inside `PublicLayout`. Skip separate dashboard layouts (YAGNI).

- [ ] **Step 4: Router**

`src/router.jsx`:
```jsx
import { createBrowserRouter } from 'react-router-dom'
import PublicLayout from './layouts/PublicLayout'
import GuestRoute from './routes/GuestRoute'
import ProtectedRoute from './routes/ProtectedRoute'
import Home from './pages/Home'
import Search from './pages/Search'
import ProviderProfile from './pages/ProviderProfile'
import Login from './pages/auth/Login'
import Register from './pages/auth/Register'
import MyBookings from './pages/customer/MyBookings'
import Wishlist from './pages/customer/Wishlist'
import IncomingBookings from './pages/provider/IncomingBookings'
import ProvidersApproval from './pages/admin/ProvidersApproval'

export const router = createBrowserRouter([
  {
    element: <PublicLayout />,
    children: [
      { path: '/', element: <Home /> },
      { path: '/search', element: <Search /> },
      { path: '/providers/:id', element: <ProviderProfile /> },
      { path: '/login', element: <GuestRoute><Login /></GuestRoute> },
      { path: '/register', element: <GuestRoute><Register /></GuestRoute> },
      { path: '/bookings', element: <ProtectedRoute roles={['customer']}><MyBookings /></ProtectedRoute> },
      { path: '/wishlist', element: <ProtectedRoute roles={['customer']}><Wishlist /></ProtectedRoute> },
      { path: '/provider/bookings', element: <ProtectedRoute roles={['provider']}><IncomingBookings /></ProtectedRoute> },
      { path: '/admin/providers', element: <ProtectedRoute roles={['admin']}><ProvidersApproval /></ProtectedRoute> },
    ],
  },
])
```
> Note: all page files must exist before `npm run build`. Create stub pages in Phase J, then fill them. To build incrementally, create each page file in Phase J before first build.

- [ ] **Step 5: Commit** (after Phase J pages exist and build passes).

---

## Phase J — Frontend Pages

> Create all page files below, then run `npm run build` once at the end of the phase.

### Task J1: Auth pages (UC1/UC2) — Login, Register

**Files:** `src/pages/auth/Login.jsx`, `src/pages/auth/Register.jsx`

- [ ] **Step 1: Login**

`src/pages/auth/Login.jsx`:
```jsx
import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import Field from '../../components/ui/Field'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ login: '', password: '' })
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setError('')
    try {
      const user = await login(form)
      navigate(user.role === 'admin' ? '/admin/providers' : user.role === 'provider' ? '/provider/bookings' : '/')
    } catch (err) {
      setError(err.response?.data?.message || 'تعذّر تسجيل الدخول')
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="mx-auto max-w-sm space-y-4 rounded-xl bg-white p-6 shadow">
      <h1 className="text-xl font-bold">تسجيل الدخول</h1>
      <Alert type="error">{error}</Alert>
      <Field label="البريد الإلكتروني أو الهاتف" value={form.login} onChange={(e) => setForm({ ...form, login: e.target.value })} required />
      <Field label="كلمة المرور" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required />
      <Button type="submit" disabled={busy} className="w-full">{busy ? '...' : 'دخول'}</Button>
    </form>
  )
}
```

- [ ] **Step 2: Register**

`src/pages/auth/Register.jsx`:
```jsx
import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import { providersApi } from '../../api/providers'
import Field from '../../components/ui/Field'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'

export default function Register() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const { data: categories = [] } = useQuery({ queryKey: ['categories'], queryFn: providersApi.categories })
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '', role: 'customer', city: '', category_id: '', headline: '' })
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    try {
      const user = await register(form)
      navigate(user.role === 'provider' ? '/provider/bookings' : '/')
    } catch (err) {
      setErrors(err.response?.data?.errors || { _: [err.response?.data?.message || 'خطأ'] })
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="mx-auto max-w-md space-y-4 rounded-xl bg-white p-6 shadow">
      <h1 className="text-xl font-bold">إنشاء حساب</h1>
      {errors._ && <Alert type="error">{errors._[0]}</Alert>}
      <Field label="الاسم" value={form.name} onChange={set('name')} error={errors.name?.[0]} required />
      <Field label="البريد الإلكتروني" type="email" value={form.email} onChange={set('email')} error={errors.email?.[0]} required />
      <Field label="الهاتف" value={form.phone} onChange={set('phone')} error={errors.phone?.[0]} />
      <Field label="المدينة" value={form.city} onChange={set('city')} error={errors.city?.[0]} />
      <Field as="select" label="نوع الحساب" value={form.role} onChange={set('role')}>
        <option value="customer">عميل</option>
        <option value="provider">مزوّد خدمة</option>
      </Field>
      {form.role === 'provider' && (
        <>
          <Field as="select" label="التصنيف" value={form.category_id} onChange={set('category_id')} error={errors.category_id?.[0]} required>
            <option value="">اختر تصنيفاً</option>
            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </Field>
          <Field label="نبذة مختصرة" value={form.headline} onChange={set('headline')} error={errors.headline?.[0]} />
        </>
      )}
      <Field label="كلمة المرور" type="password" value={form.password} onChange={set('password')} error={errors.password?.[0]} required />
      <Field label="تأكيد كلمة المرور" type="password" value={form.password_confirmation} onChange={set('password_confirmation')} required />
      <Button type="submit" disabled={busy} className="w-full">{busy ? '...' : 'تسجيل'}</Button>
    </form>
  )
}
```

---

### Task J2: ProviderCard + FavoriteButton + Home

**Files:** `src/components/ProviderCard.jsx`, `src/components/FavoriteButton.jsx`, `src/pages/Home.jsx`

- [ ] **Step 1: FavoriteButton**

`src/components/FavoriteButton.jsx`:
```jsx
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { wishlistApi } from '../api/wishlist'
import { useAuth } from '../context/AuthContext'

export default function FavoriteButton({ providerId }) {
  const { user } = useAuth()
  const qc = useQueryClient()
  const enabled = user?.role === 'customer'
  const { data: wishlist = [] } = useQuery({ queryKey: ['wishlist'], queryFn: wishlistApi.list, enabled })
  const isSaved = wishlist.some((p) => p.id === providerId)

  const toggle = useMutation({
    mutationFn: () => (isSaved ? wishlistApi.remove(providerId) : wishlistApi.add(providerId)),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['wishlist'] }),
  })

  if (!enabled) return null
  return (
    <button type="button" onClick={() => toggle.mutate()} className="text-xl" aria-label="favorite">
      {isSaved ? '❤️' : '🤍'}
    </button>
  )
}
```

- [ ] **Step 2: ProviderCard**

`src/components/ProviderCard.jsx`:
```jsx
import { Link } from 'react-router-dom'
import FavoriteButton from './FavoriteButton'

export default function ProviderCard({ provider }) {
  return (
    <div className="rounded-xl bg-white p-4 shadow transition hover:shadow-md">
      <div className="flex items-start justify-between">
        <div>
          <h3 className="font-bold">{provider.name}</h3>
          <p className="text-sm text-gray-500">{provider.category?.name} · {provider.city}</p>
        </div>
        <FavoriteButton providerId={provider.id} />
      </div>
      <p className="mt-2 text-sm">{provider.headline}</p>
      <div className="mt-3 flex items-center justify-between">
        <span className="text-sm text-gold">★ {provider.rating_avg} ({provider.rating_count})</span>
        <Link to={`/providers/${provider.id}`} className="text-sm font-medium text-teal">عرض الملف</Link>
      </div>
    </div>
  )
}
```

- [ ] **Step 3: Home**

`src/pages/Home.jsx`:
```jsx
import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { providersApi } from '../api/providers'
import ProviderCard from '../components/ProviderCard'
import Button from '../components/ui/Button'

export default function Home() {
  const navigate = useNavigate()
  const [q, setQ] = useState('')
  const { data } = useQuery({ queryKey: ['providers', { sort: 'rating' }], queryFn: () => providersApi.list({ sort: 'rating' }) })
  const featured = (data?.items || []).slice(0, 6)

  return (
    <div className="space-y-8">
      <section className="rounded-2xl bg-teal p-10 text-center text-white">
        <h1 className="text-3xl font-bold">ابحث عن أفضل الحِرفيين في ليبيا</h1>
        <p className="mt-2 opacity-90">سبّاكة، كهرباء، نجارة والمزيد</p>
        <form onSubmit={(e) => { e.preventDefault(); navigate(`/search?q=${encodeURIComponent(q)}`) }} className="mx-auto mt-5 flex max-w-md gap-2">
          <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="ماذا تحتاج؟" className="flex-1 rounded-lg px-3 py-2 text-ink" />
          <Button variant="gold" type="submit">بحث</Button>
        </form>
      </section>
      <section>
        <h2 className="mb-4 text-xl font-bold">حِرفيون مميّزون</h2>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {featured.map((p) => <ProviderCard key={p.id} provider={p} />)}
        </div>
      </section>
    </div>
  )
}
```

---

### Task J3: Search page (UC3)

**Files:** `src/pages/Search.jsx`

- [ ] **Step 1: Search**

`src/pages/Search.jsx`:
```jsx
import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { providersApi } from '../api/providers'
import ProviderCard from '../components/ProviderCard'
import Field from '../components/ui/Field'
import Button from '../components/ui/Button'
import Spinner from '../components/ui/Spinner'

export default function Search() {
  const [searchParams] = useSearchParams()
  const { data: categories = [] } = useQuery({ queryKey: ['categories'], queryFn: providersApi.categories })
  const [filters, setFilters] = useState({
    q: searchParams.get('q') || '',
    category_id: searchParams.get('category_id') || '',
    city: '',
    min_rating: '',
    sort: 'rating',
    page: 1,
  })

  const params = Object.fromEntries(Object.entries(filters).filter(([, v]) => v !== '' && v != null))
  const { data, isLoading } = useQuery({ queryKey: ['providers', params], queryFn: () => providersApi.list(params) })
  const items = data?.items || []
  const meta = data?.meta

  const set = (k) => (e) => setFilters({ ...filters, [k]: e.target.value, page: 1 })

  return (
    <div className="grid gap-6 md:grid-cols-[260px_1fr]">
      <aside className="space-y-4 rounded-xl bg-white p-4 shadow">
        <Field label="بحث" value={filters.q} onChange={set('q')} />
        <Field as="select" label="التصنيف" value={filters.category_id} onChange={set('category_id')}>
          <option value="">الكل</option>
          {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </Field>
        <Field label="المدينة" value={filters.city} onChange={set('city')} />
        <Field as="select" label="أقل تقييم" value={filters.min_rating} onChange={set('min_rating')}>
          <option value="">أي</option>
          <option value="3">3+</option>
          <option value="4">4+</option>
          <option value="4.5">4.5+</option>
        </Field>
        <Field as="select" label="ترتيب" value={filters.sort} onChange={set('sort')}>
          <option value="rating">الأعلى تقييماً</option>
          <option value="newest">الأحدث</option>
        </Field>
      </aside>
      <section>
        {isLoading ? <Spinner /> : items.length === 0 ? (
          <p className="rounded-xl bg-white p-8 text-center text-gray-500 shadow">لا توجد نتائج مطابقة</p>
        ) : (
          <div className="grid gap-4 sm:grid-cols-2">
            {items.map((p) => <ProviderCard key={p.id} provider={p} />)}
          </div>
        )}
        {meta && meta.last_page > 1 && (
          <div className="mt-6 flex justify-center gap-2">
            <Button variant="ghost" disabled={filters.page <= 1} onClick={() => setFilters({ ...filters, page: filters.page - 1 })}>السابق</Button>
            <span className="px-3 py-2 text-sm">{meta.current_page} / {meta.last_page}</span>
            <Button variant="ghost" disabled={filters.page >= meta.last_page} onClick={() => setFilters({ ...filters, page: filters.page + 1 })}>التالي</Button>
          </div>
        )}
      </section>
    </div>
  )
}
```

---

### Task J4: ProviderProfile + Booking modal (UC5)

**Files:** `src/pages/ProviderProfile.jsx`

- [ ] **Step 1: ProviderProfile**

`src/pages/ProviderProfile.jsx`:
```jsx
import { useState } from 'react'
import { useParams } from 'react-router-dom'
import { useMutation, useQuery } from '@tanstack/react-query'
import { providersApi } from '../api/providers'
import { bookingsApi } from '../api/bookings'
import { useAuth } from '../context/AuthContext'
import FavoriteButton from '../components/FavoriteButton'
import Field from '../components/ui/Field'
import Button from '../components/ui/Button'
import Alert from '../components/ui/Alert'
import Spinner from '../components/ui/Spinner'

export default function ProviderProfile() {
  const { id } = useParams()
  const { user } = useAuth()
  const { data: provider, isLoading } = useQuery({ queryKey: ['provider', id], queryFn: () => providersApi.show(id) })
  const [open, setOpen] = useState(false)
  const [form, setForm] = useState({ service_description: '', preferred_date: '' })
  const [msg, setMsg] = useState('')

  const book = useMutation({
    mutationFn: () => bookingsApi.create({ provider_profile_id: Number(id), ...form }),
    onSuccess: () => { setMsg('تم إرسال طلب الحجز بنجاح'); setOpen(false); setForm({ service_description: '', preferred_date: '' }) },
    onError: (err) => setMsg(err.response?.data?.message || 'تعذّر إرسال الطلب'),
  })

  if (isLoading) return <Spinner />
  if (!provider) return <Alert type="error">الملف غير متوفر</Alert>

  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <div className="rounded-xl bg-white p-6 shadow">
        <div className="flex items-start justify-between">
          <div>
            <h1 className="text-2xl font-bold">{provider.name}</h1>
            <p className="text-gray-500">{provider.category?.name} · {provider.city}</p>
            <p className="mt-1 text-gold">★ {provider.rating_avg} ({provider.rating_count})</p>
          </div>
          <FavoriteButton providerId={provider.id} />
        </div>
        <p className="mt-4">{provider.headline}</p>
        <p className="mt-2 text-sm text-gray-600">{provider.bio}</p>
        {msg && <div className="mt-4"><Alert type="success">{msg}</Alert></div>}
        {user?.role === 'customer' && (
          <Button className="mt-4" onClick={() => setOpen(true)}>احجز الآن</Button>
        )}
      </div>

      {open && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
          <form onSubmit={(e) => { e.preventDefault(); book.mutate() }} className="w-full max-w-md space-y-4 rounded-xl bg-white p-6">
            <h2 className="text-lg font-bold">طلب حجز</h2>
            <Field as="textarea" label="وصف الخدمة المطلوبة" value={form.service_description} onChange={(e) => setForm({ ...form, service_description: e.target.value })} required />
            <Field type="date" label="التاريخ المفضّل" value={form.preferred_date} onChange={(e) => setForm({ ...form, preferred_date: e.target.value })} />
            <div className="flex gap-2">
              <Button type="submit" disabled={book.isPending}>إرسال</Button>
              <Button type="button" variant="ghost" onClick={() => setOpen(false)}>إلغاء</Button>
            </div>
          </form>
        </div>
      )}
    </div>
  )
}
```

---

### Task J5: Customer MyBookings + Wishlist (UC5/UC6)

**Files:** `src/pages/customer/MyBookings.jsx`, `src/pages/customer/Wishlist.jsx`

- [ ] **Step 1: MyBookings**

`src/pages/customer/MyBookings.jsx`:
```jsx
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { bookingsApi } from '../../api/bookings'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'

const STATUS_AR = { pending: 'قيد الانتظار', accepted: 'مقبول', rejected: 'مرفوض', cancelled: 'ملغى' }

export default function MyBookings() {
  const qc = useQueryClient()
  const { data: bookings = [], isLoading } = useQuery({ queryKey: ['bookings'], queryFn: bookingsApi.list })
  const cancel = useMutation({ mutationFn: bookingsApi.cancel, onSuccess: () => qc.invalidateQueries({ queryKey: ['bookings'] }) })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">طلباتي</h1>
      {bookings.length === 0 && <p className="text-gray-500">لا توجد طلبات بعد</p>}
      {bookings.map((b) => (
        <div key={b.id} className="rounded-xl bg-white p-4 shadow">
          <div className="flex items-center justify-between">
            <h3 className="font-bold">{b.provider?.name}</h3>
            <span className="text-sm">{STATUS_AR[b.status]}</span>
          </div>
          <p className="mt-1 text-sm text-gray-600">{b.service_description}</p>
          {b.preferred_date && <p className="text-xs text-gray-400">التاريخ: {b.preferred_date}</p>}
          {['pending', 'accepted'].includes(b.status) && (
            <Button variant="danger" className="mt-3" onClick={() => cancel.mutate(b.id)}>إلغاء</Button>
          )}
        </div>
      ))}
    </div>
  )
}
```

- [ ] **Step 2: Wishlist**

`src/pages/customer/Wishlist.jsx`:
```jsx
import { useQuery } from '@tanstack/react-query'
import { wishlistApi } from '../../api/wishlist'
import ProviderCard from '../../components/ProviderCard'
import Spinner from '../../components/ui/Spinner'

export default function Wishlist() {
  const { data: providers = [], isLoading } = useQuery({ queryKey: ['wishlist'], queryFn: wishlistApi.list })
  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">المفضّلة</h1>
      {providers.length === 0 ? (
        <p className="text-gray-500">قائمة المفضّلة فارغة</p>
      ) : (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {providers.map((p) => <ProviderCard key={p.id} provider={p} />)}
        </div>
      )}
    </div>
  )
}
```

---

### Task J6: Provider IncomingBookings + Admin ProvidersApproval (UC4/UC5)

**Files:** `src/pages/provider/IncomingBookings.jsx`, `src/pages/admin/ProvidersApproval.jsx`

- [ ] **Step 1: IncomingBookings**

`src/pages/provider/IncomingBookings.jsx`:
```jsx
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { bookingsApi } from '../../api/bookings'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'

const STATUS_AR = { pending: 'قيد الانتظار', accepted: 'مقبول', rejected: 'مرفوض', cancelled: 'ملغى' }

export default function IncomingBookings() {
  const qc = useQueryClient()
  const { data: bookings = [], isLoading } = useQuery({ queryKey: ['bookings'], queryFn: bookingsApi.list })
  const accept = useMutation({ mutationFn: bookingsApi.accept, onSuccess: () => qc.invalidateQueries({ queryKey: ['bookings'] }) })
  const reject = useMutation({ mutationFn: bookingsApi.reject, onSuccess: () => qc.invalidateQueries({ queryKey: ['bookings'] }) })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">الطلبات الواردة</h1>
      {bookings.length === 0 && <p className="text-gray-500">لا توجد طلبات</p>}
      {bookings.map((b) => (
        <div key={b.id} className="rounded-xl bg-white p-4 shadow">
          <div className="flex items-center justify-between">
            <h3 className="font-bold">{b.customer?.name}</h3>
            <span className="text-sm">{STATUS_AR[b.status]}</span>
          </div>
          <p className="mt-1 text-sm text-gray-600">{b.service_description}</p>
          {b.status === 'pending' && (
            <div className="mt-3 flex gap-2">
              <Button onClick={() => accept.mutate(b.id)}>قبول</Button>
              <Button variant="danger" onClick={() => reject.mutate(b.id)}>رفض</Button>
            </div>
          )}
        </div>
      ))}
    </div>
  )
}
```

- [ ] **Step 2: ProvidersApproval**

`src/pages/admin/ProvidersApproval.jsx`:
```jsx
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { adminApi } from '../../api/admin'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'

export default function ProvidersApproval() {
  const qc = useQueryClient()
  const { data, isLoading } = useQuery({ queryKey: ['admin', 'providers', 'pending'], queryFn: () => adminApi.providers('pending') })
  const items = data?.items || []
  const approve = useMutation({ mutationFn: adminApi.approve, onSuccess: () => qc.invalidateQueries({ queryKey: ['admin', 'providers', 'pending'] }) })
  const reject = useMutation({ mutationFn: adminApi.reject, onSuccess: () => qc.invalidateQueries({ queryKey: ['admin', 'providers', 'pending'] }) })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <h1 className="text-xl font-bold">طلبات اعتماد الحِرفيين</h1>
      {items.length === 0 && <p className="text-gray-500">لا توجد طلبات معلّقة</p>}
      {items.map((p) => (
        <div key={p.id} className="flex items-center justify-between rounded-xl bg-white p-4 shadow">
          <div>
            <h3 className="font-bold">{p.name}</h3>
            <p className="text-sm text-gray-500">{p.category?.name} · {p.city}</p>
          </div>
          <div className="flex gap-2">
            <Button onClick={() => approve.mutate(p.id)}>اعتماد</Button>
            <Button variant="danger" onClick={() => reject.mutate(p.id)}>رفض</Button>
          </div>
        </div>
      ))}
    </div>
  )
}
```

- [ ] **Step 3: Build**

```bash
npm run build
```
Expected: build succeeds (no missing imports). Fix any unresolved import paths.

- [ ] **Step 4: Commit**

```bash
git add -A && git commit -m "feat(frontend): full SPA — auth, search, booking, wishlist, admin (UC1-UC6)"
```

---

## Phase K — End-to-End Verification

### Task K1: Run both apps and verify each use case

- [ ] **Step 1: Start backend**

```bash
cd ../../backend/herfaa_practice && php artisan serve --host=127.0.0.1 --port=8000
```

- [ ] **Step 2: Start frontend (new terminal)**

```bash
cd front/my-app && npm run dev
```

- [ ] **Step 3: Manual checklist** (use seeded accounts, all password `password`)
  - UC1: Register a new customer and a new provider (provider lands pending).
  - UC2: Login `ali@herfaa.ly` (customer); confirm suspended login blocked (suspend a user via admin, try login → 403).
  - UC3: Search page filters by category/city/rating; "no results" shows for impossible filter.
  - UC4: Login `admin@herfaa.ly`, approve `pending@herfaa.ly` → it appears in search.
  - UC5: As customer, open a provider, book → appears in طلباتي pending; as that provider, accept/reject.
  - UC6: As customer, heart a provider → appears in المفضّلة; heart again toggles off; no duplicate error.

- [ ] **Step 4: Final full backend test run**

```bash
cd backend/herfaa_practice && php artisan test
```
Expected: all feature + unit tests green.

- [ ] **Step 5: Commit any fixes**

```bash
git add -A && git commit -m "test: end-to-end verification fixes"
```

---

## Self-Review Notes (coverage map)

| Spec requirement | Task |
|---|---|
| UC1 Registration (customer + provider pending profile) | C1, J1 |
| UC2 Login (email/phone, suspended blocked) | C2, J1 |
| UC3 Search & Filter | D1, D2, J2, J3 |
| UC4 Admin moderation + user suspend | E1, J6 |
| UC5 Booking create/accept/reject/cancel | F1, F2, J4, J5, J6 |
| UC6 Wishlist add/dup/remove | G1, J2, J5 |
| Envelope + RBAC | A2 |
| MySQL + seed | A1, H1 |
| RTL Arabic UI | I1 |
| Feature tests per UC | C–G |
