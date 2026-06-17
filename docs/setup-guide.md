# Project Setup Guide

This guide is written for a developer or reviewer cloning the repository on a fresh machine.

## Prerequisites

Install these tools before starting:

- PHP 8.2 or newer
- Composer 2
- Node.js 22 or newer
- npm
- MySQL 8 or SQLite
- Git

Recommended PHP extensions:

- `bcmath`
- `ctype`
- `curl`
- `dom`
- `fileinfo`
- `filter`
- `hash`
- `mbstring`
- `openssl`
- `pdo`
- `pdo_mysql` for MySQL or `pdo_sqlite` for SQLite
- `session`
- `tokenizer`
- `xml`

## 1. Clone The Repository

```bash
git clone <repository-url>
cd TaskManagement
```

On Windows PowerShell:

```powershell
git clone <repository-url>
Set-Location TaskManagement
```

## 2. Install Dependencies

Install PHP packages:

```bash
composer install
```

Install frontend packages:

```bash
npm ci
```

On Windows PowerShell, if script execution blocks `npm`, use:

```powershell
npm.cmd ci
```

## 3. Create Environment File

```bash
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

## 4. Configure The Database

### Option A: MySQL

Create a database:

```sql
CREATE DATABASE task_management;
```

Update `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=
```

Use your real MySQL username/password if different.

### Option B: SQLite

Create the SQLite file:

```bash
touch database/database.sqlite
```

On Windows PowerShell:

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

Update `.env`:

```env
DB_CONNECTION=sqlite
```

Remove or comment MySQL-specific `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` values if they are present.

## 5. Configure Queue And Mail

The project uses queued notifications.

For local development, keep:

```env
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

With `MAIL_MAILER=log`, outgoing emails are written to `storage/logs/laravel.log`.

## 6. Configure Seeded Users

Default seeded accounts are controlled by `.env`:

```env
SEED_USER_PASSWORD=password
SEED_ADMIN_NAME="Admin User"
SEED_ADMIN_EMAIL=admin@example.com
SEED_MANAGER_NAME="Manager User"
SEED_MANAGER_EMAIL=manager@example.com
SEED_EMPLOYEE_NAME="Employee User"
SEED_EMPLOYEE_EMAIL=employee@example.com
```

Default login credentials after seeding:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.com` | `password` |
| Manager | `manager@example.com` | `password` |
| Employee | `employee@example.com` | `password` |

## 7. Run Migrations And Seeders

```bash
php artisan migrate --seed
```

This creates:

- Users
- Roles and permissions tables
- Tasks
- Task assignees
- Task action items
- Task status histories
- Queued jobs tables
- Cache/session tables
- Seeded admin, manager, and employee users

To reset a local database:

```bash
php artisan migrate:fresh --seed
```

## 8. Build Frontend Assets

For production-style verification:

```bash
npm run build
```

On Windows PowerShell:

```powershell
npm.cmd run build
```

For local development with hot reload:

```bash
npm run dev
```

## 9. Run The Application

Start Laravel:

```bash
php artisan serve
```

The app is usually available at:

```text
http://127.0.0.1:8000
```

In another terminal, start the queue worker:

```bash
php artisan queue:work
```

For a single command local development flow:

```bash
composer run dev
```

This starts:

- Laravel server
- Queue listener
- Vite dev server

## 10. Verify Login Flow

Open:

```text
http://127.0.0.1:8000/login
```

Log in as admin:

```text
admin@example.com
password
```

After login, verify:

- Dashboard opens.
- Task Management is visible.
- User Management is visible for admin only.
- Audit Trails is visible for admin only.
- Manager can manage tasks but cannot access User Management.
- Employee can view assigned tasks and update checklist items.

## 11. Run Tests

Backend tests:

```bash
php artisan test
```

PHP formatting check:

```bash
vendor/bin/pint --test
```

On Windows PowerShell:

```powershell
vendor\bin\pint.bat --test
```

Frontend formatting:

```bash
npm run format:check
```

Frontend linting:

```bash
npm run lint:check
```

Production build:

```bash
npm run build
```

On Windows PowerShell:

```powershell
npm.cmd run format:check
npm.cmd run lint:check
npm.cmd run build
```

## 12. API Smoke Test

Log in:

```http
POST /api/v1/login
Content-Type: application/json
```

Body:

```json
{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "postman"
}
```

Use the returned token:

```http
Authorization: Bearer <token>
```

Try:

```http
GET /api/v1/user
GET /api/v1/tasks
GET /api/v1/reports/tasks
GET /api/v1/audit-trails
```

## Troubleshooting

### `APP_KEY` Missing

Run:

```bash
php artisan key:generate
```

### Database Connection Error

Check `.env` database values and confirm the database exists.

For MySQL:

- Confirm MySQL is running.
- Confirm database name is correct.
- Confirm username/password are correct.
- Confirm `pdo_mysql` is enabled.

For SQLite:

- Confirm `database/database.sqlite` exists.
- Confirm `DB_CONNECTION=sqlite`.

### Vite Manifest Error

Run:

```bash
npm run build
```

Or start the Vite dev server:

```bash
npm run dev
```

### Emails Not Sending

For local development, check:

```text
storage/logs/laravel.log
```

If using a real mail provider, configure all `MAIL_*` values in `.env`.

### Notifications Not Processing

Run a queue worker:

```bash
php artisan queue:work
```

### Permission Or Role Issues

Reset local data:

```bash
php artisan migrate:fresh --seed
```

This recreates roles and seeded users.

### Windows npm Script Blocked

Use `npm.cmd`:

```powershell
npm.cmd ci
npm.cmd run build
```
