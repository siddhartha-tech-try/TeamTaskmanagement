# Reviewer Guide

This guide gives a quick path for assessing the project after setup.

## Quick Verification Commands

Run:

```bash
php artisan test
vendor/bin/pint --test
npm run format:check
npm run lint:check
npm run build
```

On Windows PowerShell:

```powershell
php artisan test
vendor\bin\pint.bat --test
npm.cmd run format:check
npm.cmd run lint:check
npm.cmd run build
```

## Seeded Accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@example.com` | `password` |
| Manager | `manager@example.com` | `password` |
| Employee | `employee@example.com` | `password` |

## Web Review Flow

### Admin

Log in as:

```text
admin@example.com
password
```

Verify:

- Dashboard shows admin user metrics.
- User Management is visible.
- Audit Trails is visible.
- Admin can list non-admin users.
- Admin can approve pending users as manager or employee.
- Admin can create users and those users are approved immediately.
- Admin does not see admin accounts in user-management list.
- Admin can view all task status audit trails.

### Manager

Log in as:

```text
manager@example.com
password
```

Verify:

- User Management is not visible.
- Audit Trails is not visible.
- Task Management is visible.
- Manager can create a task.
- Manager can assign one or more employees.
- Manager can add checklist action items.
- Manager can edit due date, assignees, priority, status, and checklist items.
- Manager can soft delete a task.
- Manager can view reports through the API.

### Employee

Log in as:

```text
employee@example.com
password
```

Verify:

- Employee sees only assigned tasks.
- Employee can open task details.
- Employee can mark assigned checklist items complete.
- Employee cannot create/edit/delete tasks.
- Employee cannot access User Management or Audit Trails.

## Self-Registration Review

1. Register a new account from the public registration page.
2. Confirm the new user is created as an unapproved employee.
3. Log in as that user.
4. Confirm protected screens redirect to pending approval.
5. Log in as admin.
6. Approve the pending user as manager or employee.
7. Log in again as the approved user and verify access matches the assigned role.

## Checklist Completion Review

1. Manager creates a task assigned to an employee.
2. Manager adds several action items.
3. Employee opens task details.
4. Employee checks each action item.
5. When the last item is checked, a notification is queued/sent to the task creator/manager.
6. Manager reviews the task and updates status as needed.

With `MAIL_MAILER=log`, check:

```text
storage/logs/laravel.log
```

## API Review Flow

Login as admin:

```http
POST /api/v1/login
```

Body:

```json
{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "review"
}
```

Use the token for:

```http
GET /api/v1/user
GET /api/v1/users
GET /api/v1/tasks
GET /api/v1/audit-trails
GET /api/v1/reports/tasks
```

Login as manager and test:

```http
POST /api/v1/tasks
PATCH /api/v1/tasks/{task}
DELETE /api/v1/tasks/{task}
GET /api/v1/reports/tasks
```

Login as employee and test:

```http
GET /api/v1/tasks
GET /api/v1/tasks/{task}
PATCH /api/v1/tasks/{task}
PATCH /api/v1/tasks/{task}/action-items/{actionItem}
```

## Requirement Mapping

| Requirement | Implementation |
| --- | --- |
| Authentication and Authorization | Sanctum, Spatie roles, policies, Gate admin override |
| Admin full access | `Gate::before` in `AppServiceProvider` |
| Manager assigns/monitors tasks | Task policy, task management UI/API |
| Employee assigned-task access only | Task policy and task queries |
| Task CRUD | Web and API task controllers |
| Task fields | `tasks` migration/model/resources |
| Multiple assignees | `task_assignees` pivot |
| Checklist/action items | `task_action_items` table and task detail UI |
| Task history | `task_status_histories`, observer/event/listener |
| Audit trails | Admin web/API audit trail views |
| API resources | `app/Http/Resources/*` |
| Form requests | `app/Http/Requests/Api/*` |
| Database normalization | Separate tables for users, tasks, assignees, checklist, histories |
| Foreign keys | Migrations use constrained foreign keys |
| Queued notifications | Notification classes implement `ShouldQueue` |
| Reports | `/api/v1/reports/tasks` |
| CI | GitHub Actions test/lint workflows |
