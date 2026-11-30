# Build & Verification Status — Phase 1 Release (HTTP authorization hardening)

**Date:** 2026-11-29 · **Base:** previous `HelpDesk-System-Phase1-Final.zip` · **Scope of this round:** `ResolveTicketRequest`, `ReopenTicketRequest`, `CommentRequest` now authorize through `TicketPolicy` in `authorize()` (before input validation) + real-HTTP regression tests + docs + release packaging. Nothing else.

## Verification round — 2026-11-30 (Windows/XAMPP, PHP 8.3.36, Composer 2.10.3)

Executed in order, all green:
- `composer install` — OK (vendor resolved from existing lock; only Packagist *metadata* lookup failed offline, no dependency errors). `composer validate --strict` OK. `composer check-platform-reqs`: all success. `composer audit`: no advisories.
- `php -l` across `app/database/routes/config/tests`: 0 errors.
- `php artisan migrate:fresh --seed --force` on throw-away MySQL DB `helpdesk_verify`: OK.
- Full suite `php artisan test`: **261 passed, 1989 assertions, 0 failures** (~25 s, SQLite :memory:).
- Targeted: `HttpAuthorizationTest` + `AssignmentPriorityHttpAuthorizationTest`: 23 passed (237 assertions).

Error found and FIXED this round (blocked seeder + all tenant-domain inserts):
- Multi-tenant migration added NOT NULL `tenant_id` to `ticket_categories, ticket_sequences, tickets, ticket_comments, ticket_status_histories, ticket_activities, ticket_attachments, technician_invitations, settings`, but **nothing populated it** (trait `BelongsToTenant` unused, seeder/factories/services unaware) → `Field 'tenant_id' doesn't have a default value`, 184 tests failing.
- Fix: new `app/Support/Tenancy.php` (lazy "default" tenant + current-tenant resolver) and trait `app/Traits/FillsTenantId.php` (auto-stamps `tenant_id` on `creating`, respecting explicit values) wired into `User, Ticket, TicketCategory, TicketComment, TicketStatusHistory, TicketActivity, TicketAttachment, TechnicianInvitation, Setting`. `TicketReferenceGenerator` now scopes the per-year sequence to `tenant_id` (compound PK `tenant_id, year`).
- Minor: migration filename `0000_12_31_235959_create_tenants_table.php.php` has a doubled extension — harmless (executes fine), left untouched to preserve already-recorded migration names on existing databases.



The working environment has **no PHP, no Composer and no network access** (`php: not found`, `composer: not found`,
`apt-get`/Packagist unreachable; re-checked in this round: `which php composer` empty, `apt-get install php-cli` → "Unable to locate package", `pip download` → DNS resolution failure). Therefore:

| Check requested | Status | Detail |
|---|---|---|
| `php -l` PHP syntax check | ❌ **NOT RUN** | no PHP binary |
| Full Laravel test suite (`php artisan test`) | ❌ **NOT RUN** | no PHP |
| **HTTP Feature tests** `HttpAuthorizationTest` (16 new methods) | ❌ **NOT RUN** | written, never executed — they may contain mistakes |
| Authorization / attachment / transaction / actor-freshness tests (all Phase 1 files) | ❌ **NOT RUN** | written, never executed |
| Migration test (`migrate`, `migrate:fresh --seed`) | ❌ **NOT RUN** | no PHP. **No migration or schema change** was made in Phase 1 |
| `composer validate` / `install` / platform check / audit | ❌ **NOT RUN** | no Composer, no network |
| `composer.lock` | ❌ **NOT PRODUCED** | only Composer can resolve it; a hand-written lock would be fabricated |

**Static checks that WERE run this round (weak substitutes, NOT equivalent to `php -l` or tests):**
1. Bracket/parenthesis balance (comments and strings stripped) of the three changed requests, the new trait and `HttpAuthorizationTest.php`: balanced.
2. Pygments PHP *lexer* scan of those five files: 0 lexer error tokens. A lexer cannot detect undefined methods, wrong types or logic errors.
3. Manual re-read of every existing HTTP test that posts to `/comments`, `/resolve` or `/reopen` (`CommentAndNoteTest`, `TicketAccessTest`, `TicketWorkflowTest`) against the new request-level authorization: all of them either use an authorized actor with invalid input (still a validation response) or expect 403/redirect-to-login (still true); none depends on "validation before 403".
4. Release-package scan (this round): no `vendor/`, `node_modules/`, `.env`, `.git`, logs, SQLite files, keys or `auth.json`; `.env.example` has empty secrets; regex scan for common API-key/private-key patterns: none. The only credential-like string is the documented public demo password `Password123!` in `DemoSeeder` (demo data, not a personal credential).

**No test count, assertion count or pass/fail result is claimed.** Test *methods* added (counted with `grep -c "function test_"`, not assertions):
Phase 1 first delivery 49 (`AttachmentReliabilityTest` 19, `ServiceAuthorizationTest` 23, `TransactionIntegrityTest` 7) + `ActorFreshnessTest` 35 + `HttpAuthorizationTest` 16 (**new this round**) = **100 new test methods in Phase 1, 0 executed**.
The "154 tests" in the older report below belongs to the pre-Phase-1 build and is not re-verified.

## Errors found this round (by review, not by execution)
| # | Where | Problem | Status |
|---|---|---|---|
| D | `ResolveTicketRequest`, `ReopenTicketRequest`, `CommentRequest` | `authorize()` returned `true` → on the HTTP path Laravel validated the input before the controller's policy check (previous row C) | **Fixed** — `authorize()` delegates to `TicketPolicy` using the route-bound ticket and a freshly re-read actor; see AUDIT_REPORT "Phase 1 Release" |
| E | `AssignTicketRequest`, `UpdatePriorityRequest` | same pattern (`authorize()` = `true`) | **NOT fixed** — outside the three approved requests; AUDIT_REPORT issue L |

Previous round:

| # | Where | Problem | Status |
|---|---|---|---|
| A | `resolve()` / `reopen()` | Only the *active* check preceded input validation; role and ownership/assignment were checked after it, so an active but unauthorized caller got a `ValidationException` instead of 403 (the earlier claim "authorization first" below, row 3, was only half true) | **Fixed** — fresh actor → lock → authorize → validate input → validate transition → write |
| B | `addComment()` | Body validation ran before lock, `freshActor()` and `TicketPolicy`; CLOSED check ran before the comment/internal-note policy check; `$author` (stale object) was used for comment `user_id`, activity, audit and event | **Fixed** — lock → fresh actor → view → staff check for internal note → CLOSED → policy → validate body → write; fresh actor everywhere |
| C | HTTP layer (`ResolveTicketRequest`, `ReopenTicketRequest`, `CommentRequest`) | `authorize()` returns `true`, so form validation happens before the controller's policy check | Not fixed then; **fixed this round (row D)** |

Earlier rounds:

| # | Where | Problem | Status |
|---|---|---|---|
| 1 | `TicketWorkflowService` create/assign/startWork/resolve/close/reopen/changePriority | Phase 1 only re-checked the *active flag* in the DB; the **role** (and assignment-target role/active) still came from the caller's possibly stale `User` object | **Fixed** (previous round) |
| 2 | `AttachmentService::stage/persistStaged` | uploader's role/active taken from the passed object (stale role could set `is_internal`) | **Fixed** (previous round) |
| 3 | `resolve` / `reopen` | blank-input `ValidationException` was raised *before* authorization | **Only partly fixed then** (active check only); completed this round, see A |
| 4 | Phase 1 `BUILD_STATUS`/`AUDIT_REPORT` | claimed all mutating methods were checked against the DB; that was only true for the active flag | **Corrected** in this version |
| 5 | Phase 1 `TicketWorkflowService::addComment` (draft) | a pre-check on a stale ticket could wrongly deny a newly assigned technician | already removed in Phase 1 delivery; confirmed absent |

## What YOU must run (in this order) before trusting Phase 1
```bash
composer install                      # no lock exists: this resolves and CREATES composer.lock
composer validate --strict
composer check-platform-reqs
composer audit
find app tests database routes config -name '*.php' -print0 | xargs -0 -n1 php -l
php artisan test                                          # whole suite (old + new)
php artisan test tests/Feature/Tickets/HttpAuthorizationTest.php   # 16 methods, real HTTP — new this round
php artisan test tests/Feature/Tickets/ActorFreshnessTest.php      # 35 methods
php artisan test tests/Feature/Tickets/ServiceAuthorizationTest.php
php artisan test tests/Feature/Tickets/AttachmentReliabilityTest.php
php artisan test tests/Feature/Tickets/TransactionIntegrityTest.php
php artisan migrate:fresh --seed                          # on a throw-away database
git add composer.lock
```
Send me the output of any failure; I will fix it.

### Where a failure is most likely (honest risk list)
1. Mockery disk mocks (`Storage::shouldReceive('disk')`) in `AttachmentReliabilityTest`.
2. `Model::flushEventListeners()` in `tearDown()` of the tests that simulate DB failures.
3. `Event::fake([...])` combined with `RefreshDatabase`.
4. `ActorFreshnessTest::test_http_endpoints_still_enforce…` posts `resolution_notes = 'nope'` as a demoted technician. Before this round it probably failed (validation before 403); with request-level authorization it should now return 403. Not executed — if it still fails, this is the first place to look.
4a. `ActorFreshnessTest` additions of the previous round: `Event::fake` + `RefreshDatabase`, `Storage::fake('local')` + an uploaded-file fake, exact message comparison `__('messages.errors.ticket_closed')`.
4b. `HttpAuthorizationTest` (new): (i) the `throttle:30,1` limiter on `/comments` — at most 12 comment requests are sent per test, so it should not trigger; (ii) the stale-object tests rely on `actingAs()` keeping the passed object (stale) through the `active` middleware while the request re-reads the user from the database; (iii) the redirect assertion `assertRedirect(route('login'))` for deactivated accounts (same assertion style as the existing `TicketWorkflowTest`); (iv) the end-to-end test assumes `priority = medium` is employee-selectable (it is used the same way by `TestCase::makeTicket`).
4c. Behaviour deliberately kept: the controllers' `$this->authorize()` calls still run after the FormRequest. Because they use `$request->user()`, a test that promotes a user in the database *and* passes the old object to `actingAs()` would be refused by the controller; this cannot happen in a real request (the user is loaded per request) and no such test was written.
5. Existing pre-Phase-1 tests that might build a `User` object that is not persisted and pass it to the service (the service now refuses unsaved users with 403). None were found by reading `tests/`, but it was not executed.
6. `composer.json` constraint `nunomaduro/collision ^8.6` vs Laravel 13 was not checked by a resolver.

## Previous build report (unchanged, for reference — NOT re-verified for Phase 1)
Environment used for verification: Ubuntu 24.04, **PHP 8.3.6**, **Laravel 13.44.1**, PHPUnit 12.5.45, SQLite 3 and **MariaDB 10.11**.

### Executed and passed (runtime-verified)
| Check | Result |
|---|---|
| `php -l` on every PHP file | ✅ no syntax errors |
| Application boot, `package:discover`, route table | ✅ 53 routes |
| `php artisan migrate:fresh --seed` on MariaDB 10.11 | ✅ all migrations + seeders |
| PHPUnit on SQLite in-memory | ✅ **154 tests, 1268 assertions, 0 failures** |
| Same final PHPUnit suite on MariaDB 10.11 | ✅ **154 tests, 1268 assertions, 0 failures** |
| Live HTTP smoke test (`php artisan serve`) as Admin / Technician / Employee over ~25 pages | ✅ all pages render; forbidden pages return 403 |
| End-to-end registration → OTP (read from log mailer) → verification → dashboard | ✅ |
| Static assets served; `.env`, `composer.json`, `storage/` not web-accessible; CSP/nosniff/frame headers present | ✅ |

### NOT verified / limitations (be aware)
1. **`composer install` against Packagist was not run.** The sandbox cannot reach Packagist. Dependencies were resolved from the official GitHub repositories of the same packages (Laravel 13.44.1, Socialite 5.x, PHPUnit 12.5.x…) with a PHP 8.3 platform constraint. `composer.lock` is therefore **not shipped**; your first `composer install` will resolve normally and may pick slightly newer patch versions. Re-run `php artisan test` after installing.
2. **Not tested on Windows / XAMPP / Laragon** (Linux only). The XAMPP/Laragon instructions are standard Laravel practice but unverified here.
3. **MySQL 8** itself was not available; MariaDB 10.11 was used as the MySQL-compatible engine.
4. **UI was not visually inspected in a browser** (no screenshots, no cross-browser or mobile device testing). Markup renders and responds correctly over HTTP, and Bootstrap's responsive classes are used, but pixel-level polish is unverified.
5. **Google OAuth** was tested with mocked Socialite only — no real Google round-trip. **SMTP** was tested with the `array`/`log` mailers only — no real mail delivery.
6. **Database queue driver** (`QUEUE_CONNECTION=database` + `queue:work`) was not executed; default `sync` was tested. The scheduler/Prune job is covered only by code review.
7. No load/concurrency testing; the reference generator and row locking are implemented for concurrency but only tested sequentially (SQLite ignores row locks).
8. No penetration test; the security review is code-review + automated tests.

### Functional gaps (not implemented)
2FA · SLA/auto-close · virus scanning · email change · comment edit/delete · ticket deletion UI · bulk actions · attachment removal · admin-side creation of users other than invitations/role promotion.

### Honest completion estimate
- Required features list (24 items): **24 / 24 implemented** and covered by automated or live-HTTP checks; real Google OAuth and real SMTP delivery were verified only with mocks/log mailer.
- Overall: **≈ 90 %** of the requested scope is implemented *and* verified; the remaining ≈ 10 % is the unverified items above.


## Final authorization patch — 2026-11-29

This patch closes the remaining HTTP authorization-order gap identified in `AssignTicketRequest` and `UpdatePriorityRequest`.

- Both Form Requests now use `AuthorizesTicketAction` and authorize through `TicketPolicy` (`assign` / `updatePriority`) before validation.
- The shared trait reloads the actor from the database and rejects missing or inactive accounts before asking the policy.
- The duplicate controller-level authorization calls for these two endpoints were removed: the Form Request performs the fresh-actor policy check before validation, and `TicketWorkflowService` independently reloads and rechecks the actor before mutation. This avoids a second authorization check against a potentially stale in-memory session model.
- Added `AssignmentPriorityHttpAuthorizationTest.php` with seven HTTP-level scenarios covering forbidden-before-validation, authorized validation failures, successful Admin operations, stale demotion, and inactive accounts.
- Updated the shared trait documentation.

### Verification of this patch

- PHP CLI available: PHP 8.4.24.
- `php -l` across all 170 PHP files: 170 passed, 0 syntax errors.
- Laravel feature tests: NOT RUN. The ZIP does not include `vendor/`, and Composer is not installed in this environment. Do not interpret syntax checks as passing application tests.
- The earlier 154-test / 1,268-assertion results in the historical report refer to a previous build and do not include this patch or the later Phase 1 tests.
