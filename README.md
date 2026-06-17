# Task Management API

Multi-role task management and reporting system built with Laravel, Sanctum, Spatie Permission, queued mail notifications, and an Inertia React frontend foundation using Tailwind CSS and shadcn/ui conventions.

## Documentation

Detailed project documentation is available in:

- [Feature List](docs/feature-list.md)
- [Fresh-Clone Setup Guide](docs/setup-guide.md)
- [API Reference](docs/api-reference.md)
- [Architecture Overview](docs/architecture-overview.md)
- [Reviewer Guide](docs/reviewer-guide.md)

## Stack

- Laravel 12 and PHP 8.2+
- Laravel Sanctum token authentication
- Spatie Laravel Permission for RBAC
- Database-backed queue for notifications
- Inertia React, Vite, Tailwind CSS, and shadcn/ui-ready aliases
- PHPUnit feature tests
- Laravel Pint, Prettier, and ESLint

## Setup

Install backend and frontend dependencies:

```bash
composer install
npm ci
```

Create the environment file and app key:

```bash
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell, use:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Configure the database values in `.env`. For a local MySQL setup, create a database such as `task_management` and set:

```env
DB_CONNECTION=mysql
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and seed roles plus demo users:

```bash
php artisan migrate --seed
```

To seed only the admin user after roles are available:

```bash
php artisan db:seed --class=AdminUserSeeder
```

Build frontend assets:

```bash
npm run build
```

Run the application:

```bash
php artisan serve
```

For local full-stack development, Laravel's default script can run the server, queue listener, logs, and Vite together:

```bash
composer run dev
```

## Seeded Users

The database seeder creates these approved users when the default seed config is enabled:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.com` | `password` |
| Manager | `manager@example.com` | `password` |
| Employee | `employee@example.com` | `password` |

The password can be changed with `SEED_USER_PASSWORD` in `.env`.

## User Approval Flow

- Public self-registration creates an unapproved `employee` account.
- Unapproved users can authenticate, but protected API and web features return a pending approval response.
- Admin-created users are approved immediately.
- Admins approve pending users with a selected role of `manager` or `employee`.

## Authentication

Login with:

```http
POST /api/v1/login
```

Example body:

```json
{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "postman"
}
```

Use the returned token as:

```http
Authorization: Bearer <token>
```

## API Endpoints

| Method | Endpoint | Access |
| --- | --- | --- |
| `POST` | `/api/v1/login` | Public |
| `POST` | `/api/v1/logout` | Authenticated |
| `GET` | `/api/v1/user` | Approved authenticated user |
| `GET` | `/api/v1/roles` | Admin |
| `GET` | `/api/v1/users` | Admin |
| `POST` | `/api/v1/users` | Admin |
| `GET` | `/api/v1/users/{user}` | Admin, self |
| `PATCH` | `/api/v1/users/{user}` | Admin, self name update |
| `DELETE` | `/api/v1/users/{user}` | Admin |
| `PATCH` | `/api/v1/users/{user}/approval` | Admin |
| `GET` | `/api/v1/tasks` | Admin, Manager, assigned Employee |
| `POST` | `/api/v1/tasks` | Admin, Manager |
| `GET` | `/api/v1/tasks/{task}` | Admin, Manager, assigned Employee |
| `PATCH` | `/api/v1/tasks/{task}` | Admin, Manager, assigned Employee status only |
| `DELETE` | `/api/v1/tasks/{task}` | Admin, Manager |
| `PATCH` | `/api/v1/tasks/{task}/action-items/{actionItem}` | Assigned Employee, Admin |
| `GET` | `/api/v1/tasks/{task}/history` | Same as task view access |
| `GET` | `/api/v1/audit-trails` | Admin |
| `GET` | `/api/v1/reports/tasks` | Admin, Manager |

## Role Rules

- Admin has full access to roles, users, tasks, histories, and reports.
- Manager can manage tasks and view reports.
- Employee can view assigned tasks, update assigned task status, update assigned task checklist items, and update their own name.
- Unapproved users are blocked from protected features until an admin approves them.

## Task Features

Tasks include:

- Title and description
- Priority: `low`, `medium`, `high`
- Status: `pending`, `in-progress`, `completed`
- Due date
- Assigned user
- Creator
- Checklist action items
- Automatic status history

The task list supports filters for status, priority, assigned user, creator, due date range, overdue tasks, and text search.

## Audit Trail

Task status changes are recorded automatically through the task observer, event, and listener flow. Each history row stores the task, previous status, new status, user who made the change, and timestamp. Admins can review global audit trails in the web UI and through `/api/v1/audit-trails`.

## Notifications

Queued mail notifications are sent when:

- A task is assigned
- A task is reassigned
- A task status changes
- All task checklist action items are completed

Run the queue worker in development or production:

```bash
php artisan queue:work
```

The default local mailer can be changed in `.env`. Using `MAIL_MAILER=log` is useful for local review.

## Reports

Task reports are available at:

```http
GET /api/v1/reports/tasks
```

The response includes:

- Total task count
- Overdue count
- Breakdown by status
- Breakdown by priority
- Workload by assigned user

Supported filters:

- `assigned_to`
- `created_by`
- `due_from`
- `due_to`

## Quality Checks

Run the backend test suite:

```bash
php artisan test
```

Run PHP style checks:

```bash
vendor/bin/pint --test
```

On Windows PowerShell:

```powershell
vendor\bin\pint.bat --test
```

Run frontend formatting and lint checks:

```bash
npm run format:check
npm run lint:check
```

Build production assets:

```bash
npm run build
```

## CI

GitHub Actions workflows are included for:

- Backend tests in `.github/workflows/tests.yml`
- PHP, TypeScript, React, and formatting checks in `.github/workflows/lint.yml`

Both workflows install dependencies from lock files and run non-mutating checks suitable for pull requests and assessment review.
