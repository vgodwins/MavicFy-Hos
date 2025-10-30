# Architecture Overview

This system is a modular, multi-tenant healthcare platform designed to run on cPanel-hosted environments, prioritizing robustness, security, and maintainability.

## Architectural Style
- Modular monolith (recommended), with clear domain boundaries and shared infrastructure.
- Optional microservices or service modules for heavy workloads (e.g., imaging, reporting) if hosting permits.
- RESTful API with idempotent operations; optional GraphQL for complex querying.

## Tenancy Model
- Primary approach: Single database with strict row-level scoping via `hospital_id` on all hospital-scoped tables.
- Optional: Subdomain-based tenants (e.g., `hospital-a.example.com`) via a tenancy package.
- Governance: Data isolation, tenant-aware caching, tenant-aware queues.

## Core Domains & Boundaries
- Identity & Access: Users, roles, permissions, tokens, sessions.
- Hospitals & Departments: Hospital records, departments, services, schedules.
- Clinical Care: Patients, visits/encounters, vitals, notes, orders.
- Scheduling: Calendars, appointments, provider availability, reminders.
- Billing & Accounts: Invoices, payments, ledger, AR/AP, reporting.
- Inventory & Pharmacy: Items, stock, medicines, prescriptions, dispensing.
- Diagnostics: Lab tests/orders/results; radiology orders/reports.
- Inpatient: Wards, beds, admissions, transfers, discharges.
- HR & Payroll: Staff records, salaries, payroll runs and components.
- Documents & Files: Uploads, versions, access control, retention.
- Notifications: Email/SMS/in-app, templating, triggers.
- Analytics: Dashboards, KPIs, exports (CSV/PDF), cohorts.

## Cross-Cutting Concerns
- Authentication: Session + token (Sanctum/JWT). Optional SSO.
- Authorization: Granular RBAC; policies and gates per domain.
- Audit & Compliance: Activity logs, data access trails, immutable records.
- Security: 2FA, HTTPS-only, secure cookies, CSRF, rate limiting, IP allowlists.
- Observability: Structured logs, request tracing, metrics.
- Data Governance: PII/PHI encryption, retention, subject access requests.

## Data Flow Examples
- Appointment booking:
  1) Patient search → eligibility check → provider availability → booking → reminder
  2) Reschedule/cancel with audit trail and notification
- Clinical order (Lab):
  1) Provider creates order → lab receives → specimen → result entry → result release → notify provider/patient
- Billing:
  1) Services rendered → charge capture → invoice → payment → ledger posting → reports

## API Design Principles
- Consistent resource modeling with `/hospitals/{id}` scoping when necessary
- Idempotency keys for POST/PUT on payment and booking endpoints
- Pagination, filtering, sorting across listing endpoints
- Soft deletes with `deleted_at`, audit on destructive actions
- Versioning via `/api/v1` path; expand via media types if needed

## Database Strategy
- MySQL 8.x, InnoDB, utf8mb4
- Mandatory `hospital_id` for tenant-scoped tables; unique constraints enforced per tenant
- Referential integrity with FK constraints and cascade rules where appropriate
- Auditing tables for critical actions; outbox pattern for cross-module events

## Files & Documents
- Storage: Local (cPanel) with hardening or S3-compatible storage
- Access control: RBAC-gated reads; signed URLs for sensitive docs
- Retention: Configurable policies + legal holds

## Reporting & Analytics
- Materialized views (or summary tables) for heavy reports
- Scheduled CRON jobs to refresh aggregates
- Export via async jobs, downloadable links with expiry

## Performance & Scalability
- Caching: Redis (if available), per-tenant cache keys
- Queues: Background workers (email, reminders, report generation)
- N+1 query avoidance, indexing strategy per high-volume tables

## cPanel Considerations
- Document root set to `public/`
- `.htaccess` for routing and security headers (where feasible)
- Composer via cPanel Terminal; vendor dir not committed
- CRON jobs configured for queues and reports

## Suggested Packages (Laravel)
- Tenancy: `stancl/tenancy` (subdomain/central DB) or manual row-level scoping
- RBAC: `spatie/laravel-permission`
- Audit: `spatie/laravel-activitylog`
- Files: `spatie/laravel-medialibrary`
- Backups: `spatie/laravel-backup`
- Excel/Import: `maatwebsite/excel`

## Next Steps
- Finalize RBAC matrix
- Lock OpenAPI spec for v1
- Implement migrations & seeders
- Build auth + hospitals + patients + appointments services
- Wire billing-ledger and reporting pipelines

