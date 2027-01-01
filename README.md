# WiFi Provider Management

## Overview

A Laravel 12 application to run a local WiFi provider (RT/RW Net style):
customers, service packages, subscriptions, monthly billing and support
tickets — with role-based access for **Admin**, **Technician** and
**Customer**.

Built in slices. Slice 1 is the foundation: database schema, Eloquent
models, seed data, role middleware, authentication and a role-aware
dashboard. Slice 2 adds customer management: admin CRUD with search and
status filter, plus a customer profile page. Slice 3 adds package and
subscription management: admin CRUD for packages and subscriptions,
one-month renewals, cancellations, an expiring-soon view and a daily
`subscriptions:remind-expiring` command. Slice 4 adds the ticket workflow:
role-scoped ticket lists, admin reporting and assignment, and the
open → in progress → resolved → closed lifecycle with reopen. Slice 5
adds payments: bill generation, receipts and a revenue report. Slice 6
adds feature tests. Slice 7 adds admin user
management: staff accounts, role changes, activation, and delete guards.
Slice 8 adds admin operations widgets to the dashboard: overdue bills,
unassigned tickets, technician workload and package popularity.
Slice 9 adds customer self-service tickets: customers report their own
problems and reopen their own resolved tickets. Slice 10 adds admin
CSV exports for customers and payments
(104 tests, 395 assertions).

| At a glance | |
| --- | --- |
| Roles | Admin, Technician, Customer |
| Modules | Customers, packages, subscriptions, payments, tickets, users |
| Billing | Monthly bills, receipts (`INV-00001` references), revenue report |
| Automation | Daily 07:00 expiry check + renewal reminders (14-day window) |
| Tests | 104 tests (99 feature + 5 unit), in-memory SQLite |

### Who can do what

| Area | Admin | Technician | Customer |
| --- | --- | --- | --- |
| Customers / packages / subscriptions | Full CRUD | — | Own profile + subscription only |
| Payments | Generate, record, mark paid, report | — | Own bills + receipts only |
| Tickets | Report, assign, close, reopen | Start + resolve assigned tickets | Report own problem, reopen own ticket |
| Users | Create staff, change roles, activate/deactivate | — | — |
| Dashboard | Counts, revenue, expiring soon, operations widgets | Assigned queue | Own package, bills, tickets |

## Features

- **Roles** — Admin manages everything, Technicians install subscriptions
  and resolve assigned tickets, Customers see only their own subscription,
  payments and tickets (`role` middleware + `User::ROLES`).
- **Customers** — profile with phone, address and ID card number; may be
  linked to a login account or registered walk-in by an admin. Admins get
  full CRUD with search (name/phone/email) and a status filter
  (`GET /customers`, 10 per page); a customer can never be deleted while
  they have an active subscription. Customers see only their own profile,
  subscription, payments and tickets at `GET /my-profile` — the profile
  is resolved from their login, never from a URL id.
- **Packages** — internet plans with speed (Mbps) and monthly price (IDR).
  Admins get full CRUD with search and an active filter
  (`GET /packages`, 10 per page); a package can never be deleted while
  any subscription uses it — deactivate it instead, so billing history
  keeps its plan.
- **Subscriptions** — customer + package + installing technician, with
  start/end dates, installation fee and lifecycle status
  (`active`, `paused`, `expired`, `cancelled`). Admins get full CRUD with
  a customer search, a status filter and an expiring-soon view
  (`GET /subscriptions`, 10 per page); a customer can hold only one
  active subscription, and a new one can only be sold on an active
  package. Renewals extend the end date by one month
  (`POST /subscriptions/{id}/renew`); cancellations keep the record for
  billing history (`POST /subscriptions/{id}/cancel`). The daily command
  `php artisan subscriptions:remind-expiring` (scheduled 07:00) flips
  overdue active subscriptions to `expired` and lists the ones ending
  within 14 days, so the admin team can chase renewals.
- **Payments** — one bill per subscription period, paid by cash, bank
  transfer, QRIS or e-wallet; `pending` / `paid` / `failed`. Admins
  generate the next month's bill from a subscription
  (`POST /subscriptions/{id}/payments/generate`, priced at the package's
  monthly price, starting the day after the latest billed period) or
  enter one manually (`GET /payments/create`); a bill may never overlap
  another bill for the same subscription, so a customer cannot be
  charged twice for one month, and the next bill cannot be generated
  while an earlier one is still unpaid. Marking a bill paid
  (`POST /payments/{id}/mark-paid`) stamps the payment time and assigns
  its `INV-00001` reference; only a pending bill can be paid. Every bill
  has a receipt page (`GET /payments/{id}`) — customers see only their
  own bills, technicians see none. The revenue report
  (`GET /payments/report`) shows this month's revenue, outstanding
  bills, and paid totals by month (last six) and by payment method.
- **Tickets** — support requests with category (`installation`,
  `slow_connection`, `no_connection`, `billing`, `other`), priority and
  status. Admins report tickets and assign a technician
  (`GET /tickets`, 10 per page, search + status/category/priority
  filters, open tickets first by priority); the assigned technician (or
  the admin) starts and resolves them (`POST /tickets/{id}/start`,
  `POST /tickets/{id}/resolve`, resolution time stamped); only the admin
  closes a resolved ticket or reopens a resolved/closed one
  (`POST /tickets/{id}/close`, `POST /tickets/{id}/reopen`). The status
  never moves through the edit form, so the workflow history stays
  explicit, and a linked subscription must belong to the ticket's
  customer. Technicians see only their assigned tickets, customers only
  their own. Customers can also self-report a problem
  (`GET /my-tickets/create`, from the ticket list or their profile):
  the customer is resolved from the login — never from the request —
  the linked subscription must be their own and active, priority is
  capped at `high` (the office triages `urgent` and assignment), and
  at most three tickets may be open per customer at once. A customer
  whose problem came back can reopen their own resolved/closed ticket
  (`POST /my-tickets/{id}/reopen`) instead of filing a duplicate.
- **Users** — login accounts with a role and an active flag. Admins
  create staff accounts (`GET /users`, 10 per page, search + role/status
  filters), change roles, and activate or deactivate accounts; a
  deactivated user cannot sign in. The last admin can never be demoted,
  deactivated or deleted, an admin can never deactivate or delete their
  own account, and a user cannot be deleted while they have open assigned
  tickets, active installed subscriptions, or a linked customer profile.
- **Dashboard** — admin sees customer/subscription counts, open tickets,
  revenue this month, recent tickets and subscriptions expiring soon,
  plus four operations widgets: **overdue bills** (pending bills whose
  period has ended, oldest first, with the total amount outstanding —
  a bill due today is not overdue yet), **unassigned tickets** (open
  tickets with no technician, highest priority first), **technician
  workload** (per active technician: open tickets, tickets resolved
  this month including ones since closed, and total installations,
  busiest first), and **package popularity** (active subscriptions per
  package with its share of the active total; deactivated packages that
  still serve customers stay listed so the counts add up). Technicians
  see their queue; customers see their package, bills and tickets.
- **CSV exports** — admins download the customer list
  (`GET /customers/export`) and the payment list
  (`GET /payments/export`) as CSV for bookkeeping and backups. The
  export reuses the exact list query, so the search and status/method
  filters on screen decide what lands in the file — every matching
  row, not just the current page, streamed so large lists stay light.
  Files carry a UTF-8 BOM so Excel renders names correctly, cells
  starting with `=`, `+`, `-` or `@` are quote-prefixed so a crafted
  customer name cannot run as a spreadsheet formula, and the customer
  export deliberately leaves out ID card numbers.

## Tech stack

| Layer | Choice |
| --- | --- |
| Language / framework | PHP `^8.2`, Laravel `^12.0` (locked at 12.74.0 in `composer.lock`) |
| Database | MySQL by default (`.env.example`); SQLite for local development and tests |
| Views | Blade + Bootstrap 5.3.3 (CDN, no frontend build step) |
| Auth / access | Session login + `role` middleware (`admin`, `technician`, `customer`) |
| Scheduling | Laravel scheduler — `subscriptions:remind-expiring` daily at 07:00 |
| Tests | PHPUnit via `php artisan test`, SQLite `:memory:` (`phpunit.xml`) |

## Setup

Prerequisites: PHP 8.2+ with Composer, and MySQL — or SQLite if you only
want a local trial (see below).

```bash
git clone https://github.com/MuhammadRidhaRezeki/wifi-provider-management.git
cd wifi-provider-management
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` for your database (defaults to MySQL `wifi_provider`), then:

```bash
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000.

**SQLite instead of MySQL:** set `DB_CONNECTION=sqlite` in `.env`, create
the empty file with `touch database/database.sqlite`, then run the same
`php artisan migrate --seed` and `php artisan serve` commands.

**Daily expiry command:** the 07:00 schedule in `routes/console.php` only
fires while Laravel's scheduler is running — `php artisan schedule:work`
for local development, or a per-minute cron entry calling
`php artisan schedule:run` on a server. You can also run it by hand at
any time with `php artisan subscriptions:remind-expiring`.

### Demo accounts (seeded, password: `password`)

| Role       | Email                        |
| ---------- | ---------------------------- |
| Admin      | admin@wifiprovider.local     |
| Technician | teknisi1@wifiprovider.local  |
| Technician | teknisi2@wifiprovider.local  |
| Customer   | customer1@wifiprovider.local |
| Customer   | customer2@wifiprovider.local |
| Customer   | customer3@wifiprovider.local |

Seed data also includes 4 packages (10–100 Mbps, Rp 150.000–500.000/month),
6 customers with subscriptions and payments, and 3 support tickets.

> The demo accounts and seed data are for local evaluation only — do not
> seed them, or keep the `password` credential, on a public deployment.

## Data model

```
users ──< customers ──< subscriptions >── packages
   │          │  │            │  │
   │          │  │            │  └──< payments
   │          │  └──< tickets │
   │          └─────< payments│
   └──< tickets (technician)  └──< tickets (subscription)
   └──< subscriptions (technician)
```

- `users.role`: `admin` | `technician` | `customer`
- `customers.status`: `active` | `inactive` | `suspended`
- `subscriptions.status`: `active` | `paused` | `expired` | `cancelled`
- `tickets.status`: `open` | `in_progress` | `resolved` | `closed`
- `payments.status`: `pending` | `paid` | `failed`

## Project structure

```
app/
  Http/
    Controllers/AuthController.php      # login / register / logout
    Controllers/CustomerController.php  # customer CRUD (admin) + profile
    Controllers/DashboardController.php # role-aware dashboard
    Controllers/PackageController.php   # package CRUD (admin)
    Controllers/SubscriptionController.php # subscription CRUD + renew/cancel
    Controllers/TicketController.php    # ticket workflow (admin/technician/customer)
    Controllers/PaymentController.php   # billing, receipts, revenue report
    Controllers/UserController.php      # staff accounts, roles, activation (admin)
    Middleware/RoleMiddleware.php       # ->middleware('role:admin,...')
  Support/CsvExport.php                 # streamed CSV download (BOM + formula guard)
  Console/Commands/
    RemindExpiringSubscriptions.php     # subscriptions:remind-expiring (daily 07:00)
  Models/
    User.php Customer.php Package.php
    Subscription.php Ticket.php Payment.php
database/
  factories/    # UserFactory (admin/technician/customer states),
                # CustomerFactory, PackageFactory, SubscriptionFactory,
                # TicketFactory, PaymentFactory
  migrations/  # users (+role/phone, +is_active), customers, packages,
                # subscriptions, tickets, payments
  seeders/      # DatabaseSeeder, UserSeeder, PackageSeeder, CustomerSeeder
tests/
  Feature/      # AuthTest, DashboardTest, DashboardWidgetsTest,
                # CustomerTest, PackageTest, SubscriptionTest, TicketTest,
                # CustomerTicketTest, CsvExportTest, PaymentTest, UserTest,
                # ReminderCommandTest
                # (phpunit.xml: SQLite :memory:)
  Unit/         # ModelHelpersTest
resources/views/
  layouts/app.blade.php  dashboard.blade.php  welcome.blade.php
  auth/login.blade.php   auth/register.blade.php
  customers/index.blade.php  customers/_form.blade.php
  customers/create.blade.php  customers/edit.blade.php
  customers/show.blade.php    customers/profile.blade.php
  packages/  subscriptions/  # index, _form, create, edit, show each
  tickets/      # index, _form, create, create-own, edit, show
  payments/  # index, create, show (receipt), report
  users/     # index, _form, create, edit, show
routes/web.php      # web routes (role-scoped groups)
routes/console.php  # daily 07:00 expiry-reminder schedule
```

## Testing

Feature tests cover auth, role access, the dashboard, and every slice's
rules — customer/package/subscription CRUD and their delete guards,
the ticket workflow (assign → start → resolve → close → reopen, plus
wrong transitions and role scoping), billing generation, overlap and
unpaid-bill guards, mark-paid, receipts, the expiry reminder
command, user management (staff creation, role-change and
last-admin guards, deactivation blocking sign-in, delete guards), and
the dashboard operations widgets (overdue/unassigned definitions and
ordering, workload counts, package popularity), and customer
self-service tickets (forged-field, subscription-ownership,
priority-cap and open-ticket-cap guards, own-ticket reopen), and the
CSV exports (filter matching, ID-card exclusion, formula-injection
guard, admin-only access). They run against an in-memory SQLite database, so no local
database is needed:

```bash
php artisan test
# or: vendor/bin/phpunit
```

Factories for every model live in `database/factories/` (plus `admin()`,
`technician()` and `customer()` states on `UserFactory`), and
`phpunit.xml` pins the test environment to SQLite `:memory:`.

| Test file | Tests | Covers |
| --- | ---: | --- |
| `Feature/AuthTest` | 8 | Login, registration, inactive-account refusal |
| `Feature/DashboardTest` | 4 | Role-aware dashboard content |
| `Feature/DashboardWidgetsTest` | 9 | Overdue bills, unassigned tickets, workload, popularity |
| `Feature/CustomerTest` | 10 | Customer CRUD, delete guard, own profile |
| `Feature/PackageTest` | 7 | Package CRUD, delete guard |
| `Feature/SubscriptionTest` | 9 | One-active rule, renew, cancel |
| `Feature/TicketTest` | 8 | Workflow transitions, role scoping |
| `Feature/CustomerTicketTest` | 10 | Self-report guards, open cap, own reopen |
| `Feature/PaymentTest` | 9 | Generation, overlap guard, mark-paid, report |
| `Feature/ReminderCommandTest` | 4 | Expiry flip + 14-day reminder list |
| `Feature/UserTest` | 12 | Staff CRUD, last-admin and delete guards |
| `Feature/CsvExportTest` | 9 | CSV filters, ID-card exclusion, formula guard |
| `Unit/ModelHelpersTest` | 5 | Model helper methods |
| **Total** | **104** | |

## Roadmap

- [x] Slice 1 — Foundation: schema, models, seeders, roles, auth, dashboard
- [x] Slice 2 — Customer CRUD (admin) + customer profile page
- [x] Slice 3 — Package & subscription management, expiry reminders
- [x] Slice 4 — Ticket workflow (create, assign, resolve, close)
- [x] Slice 5 — Payments: billing generation, receipts, revenue report
- [x] Slice 6 — Feature tests (auth, roles, dashboard, billing)
- [x] Slice 7 — Admin user management (staff accounts, role changes, activation, delete guards)
- [x] Slice 8 — Admin dashboard operations widgets (overdue bills, unassigned tickets, technician workload, package popularity)
- [x] Slice 9 — Customer self-service tickets (report own problem, reopen own ticket)
- [x] Slice 10 — Admin CSV exports (customers + payments, filter-matched, formula-guarded)

## License

MIT — see [LICENSE](LICENSE).
