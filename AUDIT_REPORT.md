# Engineering Audit Report / Laporan Audit Rekayasa

**Subject:** `HelpDesk-System.zip` (original development build) → `HelpDesk-System-Final.zip`
**Method:** full file-by-file inspection of the original archive, then implementation, then runtime verification (see `BUILD_STATUS.md`).

## 1. State of the original archive

| Item | Finding |
|---|---|
| Size | 63 files, ~227 lines of PHP in total — every class was written as dense one-liners; hard to review and maintain |
| Its own status file | Stated honestly: "not the completed product … not runtime-verified" |
| Valid Laravel app? | Skeleton only: no `vendor/`, **no `tests/`**, no factories, no seeders that worked, no `public/.htaccess`, no storage layout, no assets |
| Migrations | 2 files. **No `jobs`/`failed_jobs` tables** (queue/notifications would break), no audit-log, invitation, settings tables |
| Routes | Only login, register, Google, logout, locale, dashboard, tickets `index/create/store/show` |
| Missing features | OTP verification, password reset, invitations, assignment, comments, internal notes, attachments, workflow actions (resolve/close/reopen), notifications, user/category management, reports, audit log, settings, profile, enforced email verification |
| Views | 6 minimal Blade templates; the interface was not bilingual in practice (hard-coded Indonesian text in controllers) |
| `TicketWorkflowService` | Only `assign()` existed |

## 2. Vulnerabilities and defects found → remediation

| # | Severity | Finding in original | Fix in final |
|---|---|---|---|
| 1 | **Critical** | `User::$fillable` contained `role`, `is_active`, `email_verified_at`, `google_id` → any `create()/update()` with request data could escalate privileges | `User::$fillable = name,email,password,locale`. Protected fields are set only via explicit `forceFill()` in trusted code. Tested (`MassAssignmentTest`, `RegistrationTest`) |
| 2 | **Critical** | `Ticket::$fillable` contained `status`, `priority`, `resolution_notes`, `resolved_at`, `closed_at`, `reference` → arbitrary status changes | `Ticket::$fillable = subject,description,category_id`. All state changes go through `TicketWorkflowService`; a model `updating` hook throws if `status` changes outside the service |
| 3 | **Critical** | Google callback called `$google->getEmailVerified()`, a method that does not exist on Socialite's user → fatal error, OAuth login impossible | Reads Google's raw `email_verified` claim |
| 4 | **High** | Google login auto-linked any existing account by email. A squatter who pre-registered a victim's address (unverified, known password) would keep access | Unverified local accounts get their password invalidated when linked; deactivated users are refused; mismatching `google_id` is refused; new accounts are always Employee. Tested |
| 5 | **High** | Registration created an active account with **no email verification** at all (`Registered` event with no listener) | Mandatory OTP verification (`verified` middleware on every app route) |
| 6 | **High** | `Auth::attempt($credentials, true)` forced "remember me" for everyone; throttle only per IP route-level | Remember-me is opt-in; additional per **email+IP** limiter (5/min) with lock-out; inactive users are rejected inside the credential check (generic error, no enumeration) |
| 7 | **High** | Inactive-user check ran *after* login; no per-request check, so deactivated users kept live sessions | `EnsureUserIsActive` middleware logs them out on the next request; deactivation also deletes their sessions and remember token |
| 8 | **Medium** | `/locale` lived inside the `auth` group, so guests could not switch language; strings were hard-coded | Public throttled route; all strings in `lang/id` + `lang/en`; key-parity test |
| 9 | **Medium** | No role middleware / policy coverage for admin and technician operations (none existed) | `TicketPolicy`, `EnsureRole`, defence-in-depth checks inside the service; every admin route tested for 403 |
| 10 | **Medium** | No attachment handling at all | Allow-list + real content-type sniffing + size/count limits + random names + private disk + authorized download (`attachment`, `nosniff`) + path-traversal guard; internal evidence hidden from employees |
| 11 | **Medium** | No audit trail | `audit_logs` + per-ticket activity + status history; secrets auto-redacted |
| 12 | Low | Password policy was `min:10` only | Min 10 + mixed case + number |

### Defects found *by the new test suite* during development (all fixed)
1. **OTP attempt counter was rolled back** — the counter increment and the lock-out ran inside a transaction that then threw, so failed attempts were never persisted and the 5-attempt limit never triggered. Now the exception is thrown after commit. (Would have allowed brute-forcing a 6-digit code.)
2. `LIKE` search escaping used a backslash, which SQLite does not honour; replaced with a portable `ESCAPE '!'` helper (also fixes literal `%`/`_` searches).
3. Reports query had an ambiguous `created_at` column after a join (HTTP 500 on MySQL and SQLite).
4. Blade `@php(...)` inline form mixed with `@php … @endphp` broke compilation of the dashboard.
5. Very short plain-text uploads (e.g. one character) are reported by libmagic as `application/octet-stream`; now accepted for `.txt/.log/.csv` only if valid UTF-8 without control bytes.
6. Changing a password did not actually sign out other devices until `authenticateSessions()` was enabled.
7. Unknown URLs bypassed the `web` middleware group so 404 pages ignored the chosen language; a fallback route fixes that.

## 3. Architecture decisions
- Kept the original Enums/Models/Service naming and the idea of `TicketWorkflowService`, `ticket_sequences`, `otp_verifications`, `ticket_activities`; **rewrote** the compact code into readable, documented classes (no feature of the original was dropped).
- Added `ticket_status_histories` (clean history for reports/UI) alongside `ticket_activities` (technical activity incl. IP).
- Reference generation: per-year counter row, locked in a transaction; `UNIQUE(reference)` is the backstop.
- Accounts are never deleted (deactivated); tickets use soft deletes; categories in use cannot be deleted.
- Bootstrap 5 and Bootstrap Icons are **vendored** in `public/vendor` (MIT) so no Node build or CDN is required — which also allows a strict `script-src 'self'` CSP.

## 4. Items intentionally out of scope (documented, not faked)
Two-factor authentication, SLA timers / auto-close, antivirus scanning of uploads, e-mail address change, comment edit/delete, ticket deletion UI, user-created admins through UI beyond role promotion.

---

# Phase 1 — Backend Hardening Audit (2026-11-29)

**Method:** code review of the delivered `HelpDesk-System-Final.zip` + static reasoning. **No code was executed** (no PHP/Composer in the working environment) — see `BUILD_STATUS.md`. Findings below are therefore from reading the source, and fixes are unverified until you run the test suite.

## P1 — Attachments (`AttachmentService`)
| Finding | Risk | Fix |
|---|---|---|
| `putFileAs()` result never checked; a failed write still produced an attachment row pointing at a missing file | High (data integrity; broken downloads) | Result checked (`false`/`null`/`''` or exception ⇒ failure). Row is created only after every file is on disk |
| DB failure after a successful write left the file on disk (orphan) | Medium | `storeMany()` wraps rows in one transaction; on any `Throwable` all files written by that call are deleted (`discard()`) |
| Multi-file upload was sequential: file 3 invalid ⇒ files 1–2 stay stored | Medium | All files are validated first; nothing is written unless all pass; write failure of file N removes files 1…N-1 |
| Comment saved first, attachments afterwards: bad attachment ⇒ comment kept but user sees an error (and may resend ⇒ duplicate) | Medium | `addComment(..., $files)` saves comment + attachments + activity + audit in ONE transaction |
| Ticket saved first, attachments afterwards: same duplicate-ticket problem | Medium | `create(..., $files)` is atomic the same way |
| `AttachmentService` had no authorization of its own | Medium (defence in depth) | `stage()` calls `TicketPolicy::upload` for the uploader |

Unchanged on purpose: allow-list, real-MIME sniffing, size and count limits, sanitised display name, random server-side file name, private disk, policy-checked download, path-traversal guard in the controller.

## P2 — Service-level authorization (`TicketWorkflowService`)
| Finding | Risk | Fix |
|---|---|---|
| `addComment()` checked **only** "ticket not closed" and "internal ⇒ staff". Any user (any employee, any technician, even one on a ticket not theirs) could comment if the service was called outside the controller | High (for non-HTTP entry points) | Uses `TicketPolicy` itself (`view`, `comment`, `addInternalNote`) via `Gate::forUser()`; evaluated on the **row-locked** ticket |
| Active flag was read from the in-memory `User` (stale if deactivated meanwhile) | Medium | Actor re-read from DB in `addComment`; `create/assign/changePriority/startWork/resolve/close/reopen` check `is_active` against the DB too |
| Role taken from the in-memory model | Low | `addComment` uses the freshly loaded user (role + active) |
| Internal notes: `$internal && isStaff()` only | Medium | Requires `addInternalNote` (staff **and** owns/assigned/admin) |

No new access rules were invented: the service now defers to the existing policy, so controller and service cannot diverge. `TicketPolicy` itself was not modified.

## P3 — Transactions
Already transactional and unchanged: `create`, `assign`, `startWork`, `resolve`, `close`, `reopen`, `changePriority`, OTP flows. Fixed: `addComment` (previously transactional, but attachments were outside), `create` + attachments, attachment batch. Events (`TicketCreated`, `TicketCommentAdded`, …) are dispatched **after** commit, so a rolled-back operation sends no notification. No migration/schema change.

## P4 — Composer lock
**Not produced** (needs Composer + Packagist). `composer.json` reviewed: `php ^8.3`, `laravel/framework ^13.0`, `laravel/socialite ^5.23`; dev: faker, mockery, collision `^8.6`, phpunit `^12.0`. All appear to be used (Socialite by Google login; no unused packages spotted). `vendor/` is not in the ZIP.

## Issues found outside the requested scope (documented, NOT changed)
| # | Risk | Observation |
|---|---|---|
| A | Low–Medium | The ticket row lock is held while up to 5 files (≤ 5 MB each) are written to disk inside the comment/create transaction. Correct, but a slow disk lengthens the lock. A queued/pre-staged design would avoid it; not done to keep the change minimal |
| B | Low | Soft-deleted/force-deleted tickets and `PruneStaleRecords` never remove their files from storage ⇒ possible slow orphan growth |
| C | Low | `TicketPolicy::startWork` allows only `REOPENED`, while the service allows any transition to `IN_PROGRESS` for the assigned technician (`OPEN` with an assignee is not reachable through normal flows). Harmless today; unify if a new entry point appears |
| D | Low | Download resolves the disk from `attachment.disk` (DB value). Only reachable by someone with DB write access, but could be pinned to `config('helpdesk.uploads.disk')` |
| E | Low | If a notification listener throws a non-mail exception after commit, the user sees HTTP 500 though data was saved (mail errors are already swallowed) |
| F | Info | Docs `.doc/.xls` allow `application/octet-stream` MIME (legacy OLE detection) — weaker content check for those two extensions; they are always served as download with `nosniff` |
| G | Info | Previous reports and README quote "154 tests"; that figure is not re-validated and will change with the new tests |

---

# Phase 1 closing review — actor authorization consistency (2026-11-29)

**Method:** code review + static reasoning. **Nothing executed** (no PHP/Composer) — see `BUILD_STATUS.md`.

## Correction of an earlier statement
The Phase 1 section above says the other mutating methods "check `is_active` against the DB too". That was true for the **active flag only**. Role (`isAdmin()/isTechnician()/isEmployee()`), identity used for ownership/assignment checks, history/audit actor and the assignment target were still read from the caller's `User` object, so a demoted admin / technician holding an old object kept their old privileges inside the service.

## Fix
`TicketWorkflowService`
* New shared helpers: `freshActor()` (re-read from DB; must exist and be active, else 403), `assertAssignedTechnician()`, `assertOwnerOrAdmin()`. Duplicated inline checks and the old `isActiveActor()` were removed.
* **Every** public mutating method (`create, assign, startWork, resolve, close, reopen, changePriority, addComment`) starts with `$actor = $this->freshActor($actor)` and uses only that fresh model for authorization, history, activity, audit and events.
* Policy as single source of truth where the rule has no extra status condition: `create` → `TicketPolicy::create`, `changePriority` → `TicketPolicy::updatePriority`, `addComment` → `view/comment/addInternalNote`. Status-dependent rules (assign/startWork/resolve/close/reopen) keep the service's existing transition errors (`ValidationException`) and mirror the policy's role/ownership conditions — deliberately not rerouted through Gate, to avoid turning today's validation errors into 403s.
* `assign()` re-reads the **target technician** from the DB: must exist, be a technician and be active (previously judged on the passed object).
* ~~Authorization now precedes input validation in `resolve()`/`reopen()`.~~ **Corrected below:** that round only moved the *active-actor* check ahead of validation; role and ownership/assignment were still checked after it. Fixed in the next section.

`AttachmentService`
* `stage()` and `persistStaged()` use a fresh uploader (`freshUploader()`: exists + active, else 403), so a forged or stale role cannot create `is_internal` attachments or pass `TicketPolicy::upload`.

No change to: `TicketPolicy`, workflow/status transitions, controllers (re-read; unchanged this round), routes, migrations, views, language files, `composer.json`.

## Regression review of Phase 1 files (re-read, not executed)
| File | Result |
|---|---|
| `AttachmentService.php` | Phase 1 behavior intact (validate-all → checked writes → one transaction → discard on failure). Added fresh-uploader check only |
| `TicketWorkflowService.php` | Atomic `create`/`addComment` with attachments intact; events still dispatched after commit; fresh actor now also used for events |
| `TicketActionController.php`, `TicketController.php` | Unchanged since Phase 1; still pass uploaded files into the service; still authorize with the policy first |
| `AttachmentReliabilityTest`, `ServiceAuthorizationTest`, `TransactionIntegrityTest` | Re-read against the new behavior; expectations (403 for unauthorized/inactive, `ValidationException` for invalid transitions/targets/closed ticket) remain consistent. No edits needed |

## New tests — `tests/Feature/Tickets/ActorFreshnessTest.php` (21 methods, not executed)
Demoted admin (assign, priority, close/reopen on behalf, internal notes) · demoted technician (resolve, startWork, internal note, upload) while still assigned · employee matrix over OPEN/IN_PROGRESS/RESOLVED/REOPENED tickets for admin/technician-only operations · forged in-memory role (employee posing as admin/technician; internal attachment stays public) · deactivated actor refused by all 8 methods with stale objects · authorization before validation · assignment targets: deactivated, demoted, employee, admin, unsaved, forged-in-memory, DB-promoted · DB-promoted admin is authorized by DB role and recorded as history actor · full lifecycle incl. two reopen cycles (8 history rows) · admin close needs note · invalid transitions still `ValidationException` · HTTP 403 for demoted users.

## Remaining issues
Unchanged list A–G above (all Low/Info, none changed), plus:
| # | Risk | Observation |
|---|---|---|
| H | Low | Each service call now costs one extra `SELECT` for the actor (and one for the target technician in `assign`). Negligible at this scale |
| I | Low | The actor is read once at method start, not locked: a deactivation committed in the microseconds between that read and the commit is not seen. Middleware already blocks the next request; locking the user row was judged out of proportion |

---

# Final correction — authorization before validation (2026-11-29)

**Method:** code review of the delivered `HelpDesk-System-Phase1-Final.zip` + static reasoning. **Nothing executed** (no PHP/Composer) — see `BUILD_STATUS.md`.

## Findings
| # | Where | Problem | Result |
|---|---|---|---|
| 1 | `resolve()` | `freshActor()` (active check) ran first, but blank-notes validation ran **before** `assertAssignedTechnician()`. An active employee / non-assignee technician sending blank notes got a `ValidationException` instead of 403 | **Fixed** |
| 2 | `reopen()` | Same, with `assertOwnerOrAdmin()` after the blank-reason validation | **Fixed** |
| 3 | `addComment()` | Body was validated (and trimmed) **before** the transaction, the lock, `freshActor()` and `TicketPolicy`. Any caller, even a deactivated or unrelated one, learned about input validation first | **Fixed** |
| 4 | `authorizeComment()` | The CLOSED check ran before the `comment` / `addInternalNote` policy check, so an actor without authority could learn the ticket was closed | **Fixed** (view → staff check → CLOSED → policy) |
| 5 | `addComment()` | `$author` (the passed object) was still used for the comment `user_id`, activity, audit and the event author, while `$actor` (fresh) was used for attachments | **Fixed** — fresh actor everywhere |

## Resulting order of checks (all three methods)
* `resolve`: fresh actor → lock → assigned technician? → trim/blank notes → transition valid? → write.
* `reopen`: fresh actor → lock → owner or admin? → trim/blank reason → transition valid? → write.
* `addComment`: lock → fresh actor → may view? → internal note ⇒ staff? → ticket CLOSED? → final `comment`/`addInternalNote` policy → trim/blank body → comment + attachments + activity + audit (one transaction; files discarded on failure) → event after commit with the fresh actor.

Everything runs inside the single `DB::transaction` that takes the row lock, so a `ValidationException` or 403 raised after the lock rolls back and writes nothing. Transaction integrity of Phase 1 (atomic comment + attachments + activity + audit; staged files discarded on failure; events after commit) is unchanged.

`TicketPolicy` was **not** modified. Policy `comment`/`addInternalNote` contain the "not CLOSED" condition, so the CLOSED check is placed before the final policy call to keep today's closed-ticket `ValidationException` for authorized callers; the staff-only rule for internal notes is mirrored (`isStaff()`) *before* the CLOSED check, and the policy call remains the final authority.

## Behaviour consequences (documented, intentional)
* Caller without view rights, or an employee writing an internal note: always 403, also on CLOSED tickets and with empty bodies.
* Authorized caller on a CLOSED ticket with an empty body: closed-ticket error (before: "required" error).
* No workflow, status, role or ownership rule changed.

## Tests (not executed)
`ActorFreshnessTest`: 21 → 35 methods; existing methods untouched. New coverage — *active but unauthorized* (not only deactivated) callers with blank input (`''`, spaces, newline/tab):
employee on tickets at every status → `resolve` 403 · non-owner employee → `reopen` 403 on RESOLVED, CLOSED and IN_PROGRESS · technician (assigned or not) → `reopen` 403 · non-assignee technician → `resolve` 403 (other technician's ticket, unassigned ticket, assignee of another ticket) · non-owner employee → empty public comment / internal note 403 (also on CLOSED) · technician without access → empty internal note / comment 403 · ticket owner → empty internal note 403 · denied calls leave no comment/activity/attachment/audit/history rows and dispatch no event.
Authorized callers with blank input still get `ValidationException` (`resolution_notes`, `reason`, `body`) and persist nothing; closed-ticket error precedes body validation; fresh actor is used for comment author, activity, audit, attachment uploader (internal flag from DB role) and event author (stale object promoted in DB); normal workflow incl. trimmed values still runs.

## Remaining issues / open observation (NOT changed — out of the requested scope)
| # | Risk | Observation |
|---|---|---|
| J | **Medium (HTTP layer)** | `ResolveTicketRequest`, `ReopenTicketRequest` and `CommentRequest` return `authorize() = true`, so on the **HTTP** path Laravel validates the input *before* `TicketActionController` calls `$this->authorize(...)`. By reading the framework lifecycle (not executed), an authenticated user without authority who posts invalid input to `/tickets/{id}/resolve`, `/reopen` or `/comments` would still receive a validation redirect/422 rather than 403. The service-level fix above does not cover this because validation has already failed before the service is called. A minimal fix would be to call the policy inside each FormRequest's `authorize()`; this changes controllers/requests, which this round's constraints exclude, so it was not done |
| K | Low | Because of J, `ActorFreshnessTest::test_http_endpoints_still_enforce_the_same_rules_for_demoted_users` posts `resolution_notes = 'nope'` (4 characters, request rule `min:10`) as a demoted technician. Read against the request rules this probably yields a validation response instead of 403. Not executed, not edited (existing test) |

---

# Phase 1 Release — HTTP authorization hardening (2026-11-29)

**Method:** code review + static reasoning of the Laravel request lifecycle. **Nothing executed** (no PHP/Composer) — see `BUILD_STATUS.md`.

## Resolves issues J and K of the previous section
| # | Where | Problem | Result |
|---|---|---|---|
| J | `ResolveTicketRequest`, `ReopenTicketRequest`, `CommentRequest` | `authorize()` returned `true`; Laravel validates the form before the controller runs `$this->authorize()`, so an unauthorized user posting invalid input could receive a validation response instead of 403 | **Fixed** — `authorize()` calls `TicketPolicy` first |
| K | `ActorFreshnessTest::test_http_endpoints_still_enforce_the_same_rules_for_demoted_users` | posted `'nope'` (< `min:10`) as a demoted technician and expected 403; with J that would have been a validation response | **Expected to pass now** (403 from the request); not executed, not edited |

## Fix
* New trait `AuthorizesTicketAction::allowedOnRouteTicket($ability)`: takes the route-model-bound `{ticket}` (a missing ticket is already a 404 before the request is resolved), re-reads the actor from the database (`exists` + `is_active`, else deny) and returns `Gate::forUser($actor)->allows($ability, $ticket)`. No authorization rule was added; `TicketPolicy` (including its `before()` hook that denies inactive users) decides everything.
* `ResolveTicketRequest` → `resolve`; `ReopenTicketRequest` → `reopen`; `CommentRequest` → `addInternalNote` when `is_internal` is truthy, otherwise `comment` (`$this->boolean('is_internal')`, identical to the controller's selection).
* Order over HTTP is now: route binding (404) → `auth`/`active`/`verified` middleware → FormRequest `authorize()` (403) → FormRequest `rules()` (validation response) → controller `$this->authorize()` (kept, second line of defence) → `TicketWorkflowService` (fresh actor, lock, authorize, validate, transition, write). Same order as the service.

## Why the actor is re-read in the request
In production `$request->user()` is loaded from the session on every request, so it is current. Re-reading removes the dependency on that object (the only place it can be stale is a test using `actingAs()` with an old object, or code that swaps the user mid-request) and mirrors `freshActor()` in the service. The controllers' own `$this->authorize()` calls still use `$request->user()`; they were left untouched on purpose (see "Remaining").

## Policy-driven consequences (unchanged semantics)
* `resolve` is IN_PROGRESS + assigned technician only → admins and non-assignees get 403, also when the status is wrong.
* `reopen` is owner/admin on RESOLVED or CLOSED only → 403 otherwise.
* `comment` / `addInternalNote` include "not CLOSED" → 403 on CLOSED tickets (this was already the HTTP behaviour via the controller; the service still reports a *validation* error for direct calls on CLOSED tickets — pre-existing difference, unchanged).

## Tests (not executed): `tests/Feature/Tickets/HttpAuthorizationTest.php` — 16 methods, real HTTP
403 before validation: non-owner employee posting empty/over-long/missing comments and internal notes (open and CLOSED tickets, form and JSON) · outsider technician (comment + internal note) · owner writing an internal note · employees resolving tickets that are not theirs with invalid *and* valid input at several statuses · non-assignee technician resolving (other technician's ticket, unassigned ticket, assignee of another ticket) · non-owner employee reopening RESOLVED/CLOSED/IN_PROGRESS tickets · technician and wrong-status reopen.
Validation still reported to authorized users: assigned technician (resolve), owner/admin (reopen), owner/technician/admin (comment and internal note), plus JSON 422.
Inactive users: deactivated accounts redirected to login by the `active` middleware for valid and invalid input · user deactivated **only in the database** (stale "active" object passes the middleware) → 403 from the request before validation · user demoted **only in the database** (stale technician/admin object) → 403.
Admin: public comment, internal note and reopen succeed; resolve is still refused (policy) · unknown ticket → 404 · full lifecycle over HTTP (create → assign → comments/notes → resolve → reopen → start → resolve → close → comment on CLOSED = 403 → admin reopen; 8 history rows, 3 comments).
Every denial/validation test also asserts that no comment, activity, audit or history row was written and the ticket state did not change.

## Remaining issues
| # | Risk | Observation |
|---|---|---|
| L | Low | `AssignTicketRequest` and `UpdatePriorityRequest` still return `true` from `authorize()`: for an unauthorized user posting invalid input, validation is reported before the controller's `authorize('assign' / 'updatePriority')`. Same class of issue as J; **not changed** (this round was limited to the three approved requests). `close` and `startWork` are not affected (the policy runs before any validation) |
| M | Info | The controllers' `$this->authorize()` calls for resolve/reopen/comment remain and now duplicate the FormRequest check. They use `$request->user()` (current in production). Removing them would be a controller change and reduces defence in depth, so they were kept |
| N | Info | Authorization in the request costs one extra `SELECT` for the actor per call (plus the service's own) — negligible |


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

# Post-audit remediation — 2026-11-30

Executed locally (PHP 8.3.36, XAMPP). Full feature suite: **261 passed (1989 assertions)**.

Closed outstanding findings:
| Finding | Resolution |
|---|---|
| D (Low) — download resolved the disk from the `ticket_attachments.disk` DB column | `TicketActionController::download` now pins the disk to `config('helpdesk.uploads.disk')` |
| B (Low) — soft-deleted tickets left their uploaded files in storage forever | `PruneStaleRecords` now purges tickets soft-deleted > 90 days: attachment files are removed from the uploads disk (best-effort, failures reported not thrown), then the ticket is force-deleted with child rows cascading via foreign keys |
| E (Low) — listener exception after commit surfaced as HTTP 500 | Verified already handled: every `Notification::send()` in `SendTicketNotifications` is wrapped in `try/catch (Throwable)` with reporting |

Confirmed already-fixed findings (verified in source, backed by the passing suite): P1/P2/P3 service & attachment reliability work, the authorization-before-validation corrections, and issues J, K, L. Still intentionally open (design trade-offs, documented above): A, C, F, G, H, I, M, N.
