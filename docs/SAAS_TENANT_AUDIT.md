# SaaS Multi-Tenant Readiness Audit

## Scope

This audit and first remediation pass converts HelpDesk from a single-workspace-oriented ticketing app into a shared-database, multi-company SaaS foundation.

**Review method:** static source review through GitHub. The application, migrations, PHPUnit suite, and browser UI have not been executed in this environment. This is an implementation branch awaiting runtime verification, not a production approval.

## Confirmed risks found and remediation

| Area | Finding | Remediation in this branch |
|---|---|---|
| Ticket visibility | Admin ticket scope returned every ticket | Ticket visibility now requires the current tenant and filters by tickets.tenant_id |
| Ticket authorization | Several policy actions did not independently verify tenant ownership | Ticket view, assignment, priority, internal notes, start, resolve, confirm, reopen, and attachment access now include tenant checks |
| Ticket creation | New tickets did not persist tenant ownership | Workflow writes the employee tenant_id and validates the category belongs to that tenant |
| Categories | Categories were global | Added tenant ownership, workspace-scoped management/selectors, and migration logic to split legacy shared categories by tenant |
| Invitations | Invitations and accepted technicians were not bound to the inviting company | Invitations now store tenant ownership; acceptance creates the account inside that workspace |
| Team onboarding | Only technician invitations were supported | Invitation role supports Employee and Technician; Admin cannot be invited |
| User management | Admin user list and edit paths were not tenant-scoped | User list, edit/update targets, and last-admin counting are tenant-scoped |
| Dashboard | Several operational queries were global | Dashboard queues, roster, resolved counts, and audit activity are constrained to the active workspace |
| Reports | Report summary and CSV export were global | Report data and export are constrained by ticket tenant |
| Audit logs | Admin could see global audit activity | Log list, action filters, and staff filter are constrained by actor tenant |
| Workspace settings | Tenant admin could change global registration/domain settings | Settings now update workspace name, support email, and default locale on the current Tenant |
| Public onboarding | /register created an employee without a workspace | /register now routes visitors to company /trial onboarding |
| App access | Tenant-less accounts could enter verified app routes | Added tenant middleware to operational routes |

## Data model changes

- tickets.tenant_id
- ticket_categories.tenant_id
- technician_invitations.tenant_id
- technician_invitations.role
- tenants.support_email
- tenants.default_locale

The tenant-boundary migration backfills tickets from their reporter, invitations from their inviter, and splits shared categories where existing tickets indicate multiple workspaces. Legacy rows that cannot be assigned to a tenant remain tenant-less and are not visible to workspace users.

## Important remaining work before production

1. Run migrations against a clean MySQL database and a copy of representative existing data. Review migration rollback and category remapping.
2. Add automated cross-tenant feature tests for every route, policy, attachment download, notification, dashboard, report, invitation, and admin action.
3. Audit remaining query paths, especially notification ownership, global search, profile, audit logging, storage paths, and background jobs.
4. Test employee/technician onboarding and invitation email delivery.
5. Decide whether assignment should introduce an explicit ASSIGNED state before IN_PROGRESS; the current workflow still starts work when Admin assigns a technician.
6. Complete browser-based visual review on desktop and mobile, then revise inconsistent or low-quality screens.
7. Vendor Bootstrap assets or update deployment documentation so the actual CDN dependency is explicit and reliable.
8. Add tenant lifecycle, trial expiry, plan limits, billing, data export, deletion, and platform-operator controls before commercial launch.
9. Review rate limiting, email verification, backup/restore, logging, monitoring, queue workers, and production storage configuration.

## Release status

**Not production-ready yet.** This branch closes several high-risk tenant-boundary gaps, but it has not been runtime-tested. Merge only after migration, automated test, and browser verification.
