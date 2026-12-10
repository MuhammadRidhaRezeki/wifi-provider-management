# WiFi Provider Management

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
adds feature tests (76 tests, 281 assertions). Slice 7 adds admin user
management: staff accounts, role changes, activation, and delete guards.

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
  their own.
- **Users** — login accounts with a role and an active flag. Admins
  create staff accounts (`GET /users`, 10 per page, search + role/status
  filters), change roles, and activate or deactivate accounts; a
  deactivated user cannot sign in. The last admin can never be demoted,
  deactivated or deleted, an admin can never deactivate or delete their
  own account, and a user cannot be deleted while they have open assigned
  tickets, active installed subscriptions, or a linked customer profile.
- **Dashboard** — admin sees customer/subscription counts, open tickets,
  revenue this month, recent tickets and subscriptions expiring soon;
  technicians see their queue; customers see their package, bills and
  tickets.

## Tech stack

- PHP 8.2+, Laravel 12, MySQL (SQLite works for local development)
- Blade + Bootstrap 5 (CDN, no frontend build step)

## Setup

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
    Middleware/RoleMiddleware.php       # ->middleware('role:admin,...')
  Models/
    User.php Customer.php Package.php
    Subscription.php Ticket.php Payment.php
database/
  factories/    # UserFactory (admin/technician/customer states),
                # CustomerFactory, PackageFactory, SubscriptionFactory,
                # TicketFactory, PaymentFactory
  migrations/  # users (+role/phone), customers, packages,
                # subscriptions, tickets, payments
  seeders/      # UserSeeder, PackageSeeder, CustomerSeeder
tests/
  Feature/      # AuthTest, DashboardTest, CustomerTest, PackageTest,
                # SubscriptionTest, TicketTest, PaymentTest,
                # ReminderCommandTest (phpunit.xml: SQLite :memory:)
resources/views/
  layouts/app.blade.php  dashboard.blade.php  welcome.blade.php
  auth/login.blade.php   auth/register.blade.php
  customers/index.blade.php  customers/_form.blade.php
  customers/create.blade.php  customers/edit.blade.php
  customers/show.blade.php    customers/profile.blade.php
  packages/  subscriptions/  tickets/  # index, _form, create, edit, show each
  payments/  # index, create, show (receipt), report
routes/web.php
```

## Testing

Feature tests cover auth, role access, the dashboard, and every slice's
rules — customer/package/subscription CRUD and their delete guards,
the ticket workflow (assign → start → resolve → close → reopen, plus
wrong transitions and role scoping), billing generation, overlap and
unpaid-bill guards, mark-paid, receipts, the expiry reminder
command, and user management (staff creation, role-change and
last-admin guards, deactivation blocking sign-in, delete guards). They run against an in-memory SQLite database, so no local
database is needed:

```bash
php artisan test
# or: vendor/bin/phpunit
```

Factories for every model live in `database/factories/` (plus `admin()`,
`technician()` and `customer()` states on `UserFactory`), and
`phpunit.xml` pins the test environment to SQLite `:memory:`.

## Roadmap

- [x] Slice 1 — Foundation: schema, models, seeders, roles, auth, dashboard
- [x] Slice 2 — Customer CRUD (admin) + customer profile page
- [x] Slice 3 — Package & subscription management, expiry reminders
- [x] Slice 4 — Ticket workflow (create, assign, resolve, close)
- [x] Slice 5 — Payments: billing generation, receipts, revenue report
- [x] Slice 6 — Feature tests (auth, roles, dashboard, billing)
- [x] Slice 7 — Admin user management (staff accounts, role changes, activation, delete guards)

## License

MIT — see [LICENSE](LICENSE).
