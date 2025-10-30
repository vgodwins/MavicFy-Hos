# MavicFy Hospital & Healthcare Management System

An advanced, multi-hospital healthcare management platform inspired by robust POS system patterns. Designed for cPanel environments with strong security, role-based access control, and modular features spanning patient care, clinical services, billing, HR/payroll, inventory, and analytics.

## Highlights
- Multi-hospital tenancy with clean data isolation and governance
- Role-based access control (RBAC) with granular permissions
- Secure by design: encryption, audit logs, 2FA, least-privilege policies
- Comprehensive modules: Patients, Appointments, Billing, Pharmacy, Lab, Radiology, Wards, HR/Payroll, Inventory, Documents, Analytics
- cPanel-ready deployment guidance and routing

## Recommended Stack (cPanel friendly)
- Backend: Laravel 11 (PHP 8.2+) or Modular PHP application
- Database: MySQL 8.x
- Cache/Queue: Redis (optional, if available on hosting)
- Frontend: Vue 3 or React (optional SPA)
- Tenancy: Row-level multi-tenancy (single DB with `hospital_id`) or subdomain-based via `stancl/tenancy`
- RBAC: `spatie/laravel-permission`
- Security & Audit: `spatie/laravel-activitylog`, 2FA (Google Authenticator), HTTPS-only
- Files: Local storage or S3-compatible provider via `spatie/laravel-medialibrary`

## Modules
- Patients & Visits: demographics, insurance, encounters, vitals, clinical notes
- Appointments & Scheduling: calendars, provider availability, reminders, overbooking rules
- Providers & Departments: roles, specialties, schedules, handoffs
- Billing & Accounts: invoices, payments, ledger, AR/AP, analytics
- Pharmacy: medicines, prescriptions, dispensing, stock control, expiry management
- Laboratory: tests, orders, results, ranges, attachments
- Radiology/Imaging: orders, modalities, reports, DICOM references
- Wards & Beds: bed management, admissions, transfers, discharges
- HR & Payroll: staff records, salaries, payroll runs, components, payslips
- Inventory & Procurement: items, stock, vendors, purchases, GRNs
- Documents & File System: uploads, previews, versioning, retention policies
- Notifications: email/SMS/in-app, configurable templates and triggers
- Analytics & Reports: dashboards, KPIs, export (CSV/PDF), cohort analysis

## Security Overview
- Enforce HTTPS, secure cookies, CSRF protection, strict session policies
- Field-level encryption for sensitive PHI/PII and KMS integration when available
- Granular RBAC, audit trails, anomaly detection, IP allowlists (Admin-only)
- Privacy by default: minimal data collection, retention policies, access reviews

## cPanel Deployment (Summary)
1. Ensure PHP 8.2+, MySQL 8, Composer available in cPanel.
2. Create an app directory and set document root to `public/`.
3. Upload code, run `composer install` in cPanel Terminal.
4. Copy `config/env.example` to `.env` and set credentials.
5. Run DB migrations (e.g., `php artisan migrate`).
6. Configure `.htaccess` in `public/` for clean routing.
7. Set necessary CRON jobs (queues, reports, backups).

Detailed steps live in `deployment/cpanel/DEPLOYMENT.md`.

## What’s Included Now
- `docs/architecture.md`: High-level architecture and module design
- `docs/openapi/openapi.yaml`: Core API skeleton (auth, hospitals, patients, appointments, billing, etc.)
- `docs/rbac/roles_permissions.yaml`: Roles and permission keys
- `db/migrations/001_schema.sql`: Initial multi-tenant database DDL
- `deployment/cpanel/DEPLOYMENT.md`: cPanel-focused deployment guidance
- `public/.htaccess`: Standard rewrite rules for PHP/Laravel routing
- `config/env.example`: Example environment configuration keys

## Roadmap
- Implement backend services per OpenAPI spec
- Integrate RBAC and auditing
- Build front-end dashboards and workflows
- Optimize reporting, caching, and long-running tasks

## License
Proprietary. All rights reserved unless otherwise agreed.

