# Changelog

## [Phase 1 – Release: HTTP authorization hardening] — 2026-11-29  *(unverified: see BUILD_STATUS.md)*

### Fixed
- **`ResolveTicketRequest`, `ReopenTicketRequest`, `CommentRequest`** — `authorize()` no longer returns `true`. It now delegates to `TicketPolicy` (`resolve`, `reopen`, and `comment` / `addInternalNote` depending on `is_internal`, the same selection the controller makes) through the route-bound `{ticket}`. Laravel runs `authorize()` before validating input, so a caller without authority now gets **403** instead of a validation response; an authorized caller with bad input still gets the normal validation response (302 + session errors, or 422 for JSON clients).
- The actor is re-read from the database inside `authorize()` (must exist and be active; current role/identity is what the policy sees), so a stale or deactivated `User` object cannot pass.

### Added
- `app/Http/Requests/Ticket/AuthorizesTicketAction.php` — small trait shared by the three requests (`allowedOnRouteTicket($ability)`). It contains no rule of its own; `TicketPolicy` stays the single source of truth.
- `tests/Feature/Tickets/HttpAuthorizationTest.php` — 16 test methods using real HTTP requests (`actingAs()->post()` / `postJson()`): non-owner employee / non-assignee technician / outsider with empty or invalid input → 403 (comments, internal notes, resolve, reopen); authorized users with invalid input → validation response (session errors and JSON 422); deactivated users (middleware redirect, and deactivated-in-DB-only with a stale object → 403); demoted-in-DB-only users; admin rights kept and admin refusals kept where the policy refuses; unknown ticket → 404; normal end-to-end workflow.

### Behaviour that changes as a consequence (no workflow/status rule changed)
- Requests that the controller already refused with 403 (via the policy) are now refused *before* validation. The status code for authorized-but-wrong-status requests is unchanged (403), but an unauthorized caller no longer sees a 302/422 validation response first.
- `ActorFreshnessTest::test_http_endpoints_still_enforce_the_same_rules_for_demoted_users` (posts `resolution_notes = 'nope'` as a demoted technician) should now match its 403 expectation; it was flagged as likely failing before this change. Not executed.

### Not changed (by design)
`TicketWorkflowService`, `AttachmentService`, `TicketPolicy`, controllers (their `$this->authorize()` calls stay as a second line of defence), routes, migrations/schema, views/frontend, language files, config, `composer.json`, `AssignTicketRequest`, `UpdatePriorityRequest`, all existing tests.

### Docs / packaging
- `CHANGELOG.md`, `AUDIT_REPORT.md`, `BUILD_STATUS.md`, `FILES_CHANGED.md`; README unzip file name → `HelpDesk-System-Phase1-Release.zip`.
- Release archive: `HelpDesk-System-Phase1-Release.zip` (no `vendor/`, `node_modules/`, `.env`, logs, SQLite files or keys; `.env.example` has empty secrets; `DemoSeeder` uses the documented public demo password `Password123!`).

### Not delivered
- `composer.lock` (needs Composer/Packagist). No test was executed (no PHP in the environment).

## [Phase 1 – Final correction: authorization before validation] — 2026-11-29  *(unverified: see BUILD_STATUS.md)*

### Fixed
- **`app/Services/TicketWorkflowService.php`**
  - `resolve()` and `reopen()`: previously only the *active* check ran before input validation; role and ownership/assignment were checked after it. New order: fresh actor → lock ticket → authorize (`assertAssignedTechnician` / `assertOwnerOrAdmin`) → validate input (trim, blank check) → validate transition → write. An active employee or non-assignee technician with blank notes/reason now gets **403**, not a validation error. Authorized actors with blank input still get a `ValidationException` (`resolution_notes` / `reason`).
  - `addComment()`: blank-body validation moved **after** authorization and inside the transaction. New order: lock ticket → `freshActor()` → `view` → internal-note staff check (role part of `addInternalNote`) → CLOSED check → final `comment` / `addInternalNote` policy check → validate body → write comment, attachments, activity, audit atomically. `authorizeComment()` was reordered accordingly (the CLOSED check now comes after the view and staff checks).
  - `addComment()`: the **fresh** actor (not the passed-in object) is now used for `user_id` of the comment, the attachment uploader, the activity, the audit log and the `TicketCommentAdded` event author.
  - Docblocks updated to describe the order of checks.

### Behaviour that changes as a consequence (no workflow/status rule changed)
- A caller who cannot view the ticket, or an employee writing an internal note, now gets 403 even when the ticket is CLOSED or the body is empty (before: closed-ticket / validation error was reported first for some of these cases).
- On a CLOSED ticket, an *authorized* caller with an empty body now gets the closed-ticket error (before: the "required" error).

### Added (tests only)
- `tests/Feature/Tickets/ActorFreshnessTest.php`: +14 test methods (21 → 35); no existing test method removed or edited. New helpers `assertForbiddenNotValidated()`, `assertValidationError()`, `trace()`, `closedTicket()`.

### Docs
- `CHANGELOG.md`, `BUILD_STATUS.md`, `AUDIT_REPORT.md`, `FILES_CHANGED.md`. The earlier statement "authorization now precedes validation in resolve()/reopen()" (previous entry) was only true for the active-flag check; corrected in `AUDIT_REPORT.md` / `BUILD_STATUS.md`.

### Not changed (by design)
`TicketPolicy`, workflow/statuses, controllers, FormRequests, routes, migrations/schema, views/frontend, language files, config, `composer.json`, `AttachmentService`, all other tests.

### Not delivered
- `composer.lock` (needs Composer/Packagist). No test was executed (no PHP in the environment).

## [Phase 1 – Final: authorization hardening] — 2026-11-29  *(unverified: see BUILD_STATUS.md)*

### Changed
- **`app/Services/TicketWorkflowService.php`**
  - New private helpers `freshActor()`, `assertAssignedTechnician()`, `assertOwnerOrAdmin()`; removed `isActiveActor()`.
  - `create, assign, startWork, resolve, close, reopen, changePriority` now re-read the actor from the database and use only that fresh model for role/ownership/assignment checks, history, audit and events (previously only `is_active` was re-read).
  - `create` → `TicketPolicy::create`; `changePriority` → `TicketPolicy::updatePriority` (evaluated on the locked ticket).
  - `assign` re-reads the target technician; must currently exist, be a technician and be active.
  - `resolve`/`reopen`: authorization now precedes blank-input validation.
- **`app/Services/AttachmentService.php`** — `stage()`/`persistStaged()` use a freshly loaded uploader (`freshUploader()`).

### Added (tests only)
- `tests/Feature/Tickets/ActorFreshnessTest.php` (21 test methods)

### Docs
- `BUILD_STATUS.md`, `AUDIT_REPORT.md` (closing section + correction of a Phase 1 statement), `CHANGELOG.md`, `FILES_CHANGED.md`; README unzip name.

### Not changed (by design)
Workflow/statuses, `TicketPolicy`, controllers, routes, migrations/schema, views/frontend, language files, config, `composer.json`, all Phase 1 tests.

### Not delivered
- `composer.lock` (cannot be generated without Composer/Packagist access).

## [Phase 1 – Backend hardening] — 2026-11-29  *(unverified: see BUILD_STATUS.md)*

### Changed
- **`app/Services/AttachmentService.php`** — rewritten internals, same public API (`store`, `storeMany`, `detectMime`, `safeName`):
  checked disk writes; validate-all-then-write; one DB transaction for rows; automatic deletion of written files on any failure;
  `TicketPolicy::upload` check; new public helpers `stage()`, `persistStaged()`, `discard()` for atomic composition.
- **`app/Services/TicketWorkflowService.php`**
  - `addComment()` now authorizes through `TicketPolicy` on the locked ticket + freshly loaded actor, rejects blank bodies, and accepts optional `$files` saved atomically with the comment.
  - `create()` accepts optional `$files`; ticket and attachments are saved atomically.
  - All mutating methods verify `is_active` against the database, not only the in-memory model.
  - Constructor now also receives `AttachmentService` (auto-wired by the container).
- **`app/Http/Controllers/TicketActionController.php`** — `comment()` passes files into the service (no separate attachment call).
- **`app/Http/Controllers/TicketController.php`** — `store()` passes files into `create()`.

### Added (tests only)
- `tests/Feature/Tickets/AttachmentReliabilityTest.php` (19 test methods)
- `tests/Feature/Tickets/ServiceAuthorizationTest.php` (23)
- `tests/Feature/Tickets/TransactionIntegrityTest.php` (7)

### Docs
- `BUILD_STATUS.md` (rewritten for Phase 1; previous report kept at the bottom), `AUDIT_REPORT.md` (Phase 1 section appended), `CHANGELOG.md`, `FILES_CHANGED.md`.

### Not changed (by design)
Workflow/statuses, `TicketPolicy`, `EnsureRole`, routes, migrations/schema, views/frontend, language files, config, `composer.json`.

### Not delivered
- `composer.lock` (cannot be generated without Composer/Packagist access).


## 2026-11-29 — Final authorization ordering patch

- Fixed `AssignTicketRequest` and `UpdatePriorityRequest` to authorize via the shared fresh-actor `AuthorizesTicketAction` trait before validation.
- Removed redundant controller authorization calls on these endpoints; request authorization and service-level fresh-actor checks remain in place.
- Added seven HTTP feature-test scenarios in `AssignmentPriorityHttpAuthorizationTest`.
- PHP syntax verification: 170/170 files passed on PHP 8.4.24. Laravel tests were not run because Composer and `vendor/` dependencies are unavailable in the build environment.
