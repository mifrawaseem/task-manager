# Testing, Coverage and Migrations

This document explains how the tests in this project work, which are unit tests and which are integration tests, how coverage is measured, and what the database migrations create.

---

## 1. How the tests run

The tests use **PHPUnit 12**, which ships with Laravel. There are two test suites, both defined in [`phpunit.xml`](../phpunit.xml):

| Suite | Folder | Kind |
|---|---|---|
| `Unit` | `tests/Unit` | Unit tests |
| `Feature` | `tests/Feature` | Integration tests |

`phpunit.xml` gives the tests their own environment, so they never touch the real MySQL database:

- **Database:** SQLite **in memory** (`DB_DATABASE=:memory:`). It is created fresh and thrown away for each test.
- **Cache, session, queue and mail:** in memory (`array` / `sync`), so no Redis, mail server or queue worker is needed.
- **Password hashing:** `BCRYPT_ROUNDS=4` to keep the tests fast.

**Run them locally:**

```sh
php artisan test                 # all tests
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

**Run them in CI:** the **Test Laravel Application** job in [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) runs these steps:

1. Install Composer and npm dependencies, then build the frontend (`npm run build`)
2. **Lint:** `php vendor/bin/pint --test` (code style, Laravel preset)
3. **Migration check:** `php artisan migrate --force` on a fresh, empty SQLite file
4. **Tests and coverage:** `php artisan test --coverage --min=60`

If any step fails, the job goes red and the **Deploy** job is skipped.

---

## 2. Unit tests vs integration tests

**Total: 50 tests, all passing:** 17 unit tests and 33 integration tests.

### Unit tests (`tests/Unit`): 17 tests

A unit test checks **one class on its own**, with **no database, no routes and no HTTP requests**. The models are built in memory, and anything the class depends on is replaced by a fake (a mock).

| File | Class under test | What it checks |
|---|---|---|
| `TaskPolicyTest.php` (13 runs) | `App\Policies\TaskPolicy` | `view`, `update` and `delete`:<br>• the owner is allowed<br>• an admin is allowed on any task<br>• another user is denied<br>• a task with no owner is denied for a normal user<br><br>`viewAny`, `create`, `restore` and `forceDelete` always return false. |
| `TaskServiceTest.php` (1) | `App\Services\TaskService` | `createTask()` creates the task through `$user->tasks()`, so the task is always linked to that user. The `User` and its `HasMany` relation are mocks, so nothing is saved. |
| `AdminMiddlewareTest.php` (3) | `App\Http\Middleware\AdminMiddleware` | An admin passes through. A normal user and a guest get **403**. The middleware is called directly with a fake request; no route is involved. |

**Why unit tests here:** these classes hold plain decision logic, such as "is this user an admin or the owner?". Testing them on their own is fast and points straight to the rule that broke.

### Integration (feature) tests (`tests/Feature`): 33 tests

An integration test sends a **real HTTP request through the whole app**:

```
route → middleware (auth, admin) → validation → policy → controller → database
```

Each test class uses the `RefreshDatabase` trait. This runs **all migrations** on the in-memory SQLite database before the tests and rolls back the changes after each test, so every test starts with a clean database.

| File | Tests | What it checks |
|---|---|---|
| **`TaskTest.php`** (written for this project) | 9 | • A guest is redirected to `/login`.<br>• A user can create a task; it is saved with their `user_id`.<br>• A missing title or an invalid priority is rejected.<br>• A user sees only their own tasks; an admin sees all tasks.<br>• The owner can edit, update and delete their task.<br>• Another user gets **403** on edit, update and delete.<br>• API: `POST /api/tasks` and `GET /api/tasks` with Sanctum auth. |
| `Auth/AuthenticationTest.php` | 4 | Login screen, logging in, wrong password, logging out |
| `Auth/RegistrationTest.php` | 2 | Register screen, registering a new user |
| `Auth/PasswordResetTest.php` | 4 | Requesting a reset link, resetting with a token |
| `Auth/PasswordUpdateTest.php` | 2 | Changing the password, which needs the current password |
| `Auth/PasswordConfirmationTest.php` | 3 | Confirm-password screen, correct and wrong password |
| `Auth/EmailVerificationTest.php` | 3 | Verify-email screen, valid and invalid link |
| `ProfileTest.php` | 5 | Viewing and updating the profile, deleting the account |
| `ExampleTest.php` | 1 | Home page returns 200 |

The `Auth/*`, `ProfileTest` and `ExampleTest` files come with **Laravel Breeze**. `TaskTest` covers this project's own feature.

**Why integration tests for tasks:** most bugs in task CRUD come from how the parts are wired together. Examples are a missing `auth` middleware, a policy that isn't called, or a task saved without its owner. Only a test that goes through the full request can catch these.

---

## 3. Coverage

**What is measured:** every PHP file in `app/`, as set in the `<source>` section of `phpunit.xml`.

**How:** CI turns on the **PCOV** coverage extension (`coverage: pcov` in the *Set up PHP* step) and runs:

```sh
php artisan test --coverage --min=60
```

This prints a coverage table per file in the CI log and **fails the job if total coverage is below 60%**. A failing job blocks the deploy, and blocks the merge if the check is set as required.

**Where to see the number:** GitHub → **Actions** → latest *Laravel CI/CD* run → **Test Laravel Application** → expand **Run tests with coverage**. The total is printed at the bottom of the table.

**Which tests cover which code:**

| Code | Covered by |
|---|---|
| `TaskController` (web and API methods) | `TaskTest` (integration) |
| `TaskService` | `TaskServiceTest` (unit) and `TaskTest` (integration) |
| `TaskPolicy` | `TaskPolicyTest` (unit) and `TaskTest` (integration) |
| `AdminMiddleware` | `AdminMiddlewareTest` (unit) |
| `Task` / `User` models | Both suites |
| Auth controllers, `ProfileController`, `LoginRequest`, `ProfileUpdateRequest` | Breeze integration tests |

> **Measured total:** _fill in from the CI log: ____ %_

**Running coverage locally** needs a coverage extension (PCOV or Xdebug) installed in PHP. Then run `php artisan test --coverage`.

---

## 4. Migrations: what they create

The migrations are in `database/migrations/` and run in filename order.

| # | Migration | What it creates or changes |
|---|---|---|
| 1 | `0001_01_01_000000_create_users_table` | **`users`**: `id`, `name`, `email` (unique), `email_verified_at`, `password`, `remember_token`, timestamps<br>**`password_reset_tokens`**: `email` (primary key), `token`, `created_at`<br>**`sessions`**: `id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity` |
| 2 | `0001_01_01_000001_create_cache_table` | **`cache`** and **`cache_locks`**: storage for the database cache driver |
| 3 | `0001_01_01_000002_create_jobs_table` | **`jobs`**, **`job_batches`** and **`failed_jobs`**: storage for the database queue driver |
| 4 | `2026_10_11_103523_create_tasks_table` | **`tasks`**: `id`, `title`, `description` (nullable), `status` (default `pending`), `priority` (default `medium`), timestamps |
| 5 | `2026_10_11_131418_add_user_id_to_tasks_table` | Adds **`tasks.user_id`**, a foreign key to `users.id`. It is nullable, and `nullOnDelete` means that when a user is deleted their tasks stay but lose their owner. |
| 6 | `2026_10_11_143127_create_personal_access_tokens_table` | **`personal_access_tokens`**: Sanctum API tokens. Each token is linked to its owner (`tokenable`), has a name, a hashed unique `token`, `abilities`, `last_used_at` and `expires_at`. |
| 7 | `2026_10_11_150311_add_role_to_users_table` | Adds **`users.role`** (default `user`). Setting it to `admin` lets that user see all tasks and open `/admin/dashboard`. |

**Where migrations run:**

| Where | Database | Why |
|---|---|---|
| CI: *Check migrations* step | Fresh SQLite file (`database/ci.sqlite`) | Proves that every migration runs from scratch without errors |
| CI: tests (`RefreshDatabase`) | SQLite in memory | Gives each test a real schema to work against |
| CD: *Deploy* job | Real MySQL in Docker | `php artisan migrate --force` applies any new migrations after the new container starts |

CI never touches the real database. Real migrations run only in the deploy job, and only after all tests have passed.
