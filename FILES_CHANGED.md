# Files changed

## This round (Phase 1 – Release: HTTP authorization hardening), relative to the previous HelpDesk-System-Phase1-Final.zip
Modified:
- app/Http/Requests/Ticket/ResolveTicketRequest.php  (`authorize()` → TicketPolicy::resolve)
- app/Http/Requests/Ticket/ReopenTicketRequest.php   (`authorize()` → TicketPolicy::reopen)
- app/Http/Requests/Ticket/CommentRequest.php        (`authorize()` → TicketPolicy::comment / addInternalNote)
- README.md (unzip file name only)
- CHANGELOG.md
- AUDIT_REPORT.md
- BUILD_STATUS.md
- FILES_CHANGED.md

Added:
- app/Http/Requests/Ticket/AuthorizesTicketAction.php  (shared trait; no rules of its own)
- tests/Feature/Tickets/HttpAuthorizationTest.php  (16 test methods, real HTTP requests)

Deleted: none.

Deliberately NOT touched: TicketWorkflowService, AttachmentService, TicketPolicy, controllers, AssignTicketRequest, UpdatePriorityRequest, routes, migrations/schema, views/frontend, lang files, config, composer.json, every existing test file (ActorFreshnessTest, ServiceAuthorizationTest, TransactionIntegrityTest, AttachmentReliabilityTest included).

## Previous round (Phase 1 – Final correction: authorization before validation)
Modified: app/Services/TicketWorkflowService.php, tests/Feature/Tickets/ActorFreshnessTest.php (+14 methods), CHANGELOG.md, BUILD_STATUS.md, AUDIT_REPORT.md, FILES_CHANGED.md

## Round before (Phase 1 – Final), relative to HelpDesk-System-Phase1.zip (kept)
Modified: app/Services/TicketWorkflowService.php, app/Services/AttachmentService.php, BUILD_STATUS.md, AUDIT_REPORT.md, CHANGELOG.md, FILES_CHANGED.md, README.md (unzip file name only)
Added: tests/Feature/Tickets/ActorFreshnessTest.php

## Phase 1 first delivery, relative to HelpDesk-System-Final.zip (kept)
Modified: app/Services/AttachmentService.php, app/Services/TicketWorkflowService.php, app/Http/Controllers/TicketActionController.php, app/Http/Controllers/TicketController.php, BUILD_STATUS.md, AUDIT_REPORT.md, README.md
Added: tests/Feature/Tickets/AttachmentReliabilityTest.php, ServiceAuthorizationTest.php, TransactionIntegrityTest.php, CHANGELOG.md, FILES_CHANGED.md

Not delivered: composer.lock (needs Composer + network).


## Final authorization ordering patch (2026-11-29)

| File | Change |
|---|---|
| `app/Http/Requests/Ticket/AssignTicketRequest.php` | Uses shared fresh-actor policy authorization for `assign` before validation. |
| `app/Http/Requests/Ticket/UpdatePriorityRequest.php` | Uses shared fresh-actor policy authorization for `updatePriority` before validation. |
| `app/Http/Requests/Ticket/AuthorizesTicketAction.php` | Documentation clarified; shared helper already reloads and checks the active actor. |
| `app/Http/Controllers/TicketActionController.php` | Removed duplicate stale-session authorization checks for assign/priority; Form Request and workflow service enforce authorization. |
| `tests/Feature/Tickets/AssignmentPriorityHttpAuthorizationTest.php` | Added seven HTTP authorization/validation-order scenarios. |
| `BUILD_STATUS.md`, `AUDIT_REPORT.md`, `CHANGELOG.md`, `FILES_CHANGED.md` | Recorded changes and verification limits. |
