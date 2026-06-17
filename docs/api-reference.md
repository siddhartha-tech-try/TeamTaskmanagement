# API Reference

All API routes are prefixed with:

```text
/api/v1
```

Protected routes require a Sanctum bearer token:

```http
Authorization: Bearer <token>
Accept: application/json
```

## Authentication

### Login

```http
POST /api/v1/login
```

Body:

```json
{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "postman"
}
```

Returns a bearer token.

### Current User

```http
GET /api/v1/user
```

Access: approved authenticated users.

### Logout

```http
POST /api/v1/logout
```

Access: authenticated users.

## Roles

### List Roles

```http
GET /api/v1/roles
```

Access: admin.

Returns `admin`, `manager`, and `employee`.

## Users

User management is admin-only. Admin accounts are excluded from user lists and cannot be managed through normal user-management screens.

### List Users

```http
GET /api/v1/users
```

Access: admin.

Query parameters:

| Name | Type | Notes |
| --- | --- | --- |
| `role` | string | `manager` or `employee` |
| `is_approved` | boolean | `true` or `false` |
| `search` | string | Name/email search |
| `per_page` | integer | 1 to 100 |

### Create User

```http
POST /api/v1/users
```

Access: admin.

Body:

```json
{
  "name": "New Manager",
  "email": "new.manager@example.com",
  "password": "secret-password",
  "roles": ["manager"]
}
```

Admin-created users are approved immediately.

### Show User

```http
GET /api/v1/users/{user}
```

Access: admin, or the authenticated user's own record.

### Update User

```http
PATCH /api/v1/users/{user}
```

Access:

- Admin can update non-admin users and roles.
- A user can update their own name only.

Body for admin:

```json
{
  "name": "Promoted User",
  "email": "promoted@example.com",
  "password": "new-password",
  "roles": ["manager"]
}
```

Body for self name update:

```json
{
  "name": "Updated Name"
}
```

### Approve User

```http
PATCH /api/v1/users/{user}/approval
```

Access: admin.

Body:

```json
{
  "role": "employee"
}
```

Allowed roles are `manager` and `employee`.

### Delete User

```http
DELETE /api/v1/users/{user}
```

Access: admin.

## Tasks

### List Tasks

```http
GET /api/v1/tasks
```

Access:

- Admin/manager can list all tasks.
- Employee can list assigned tasks only.

Query parameters:

| Name | Type | Notes |
| --- | --- | --- |
| `status` | string | `pending`, `in-progress`, `completed` |
| `priority` | string | `low`, `medium`, `high` |
| `assigned_to` | integer | Filters primary/additional assignee |
| `created_by` | integer | Filters creator |
| `due_date` | date | Exact due date |
| `due_before` | date | Due on or before |
| `due_after` | date | Due on or after |
| `search` | string | Title/description search |
| `per_page` | integer | Page size |

### Create Task

```http
POST /api/v1/tasks
```

Access: admin/manager.

Body:

```json
{
  "title": "Prepare monthly report",
  "description": "Collect department updates and prepare the summary.",
  "priority": "high",
  "status": "pending",
  "due_date": "2026-06-30",
  "assigned_to": 3,
  "assignee_ids": [3, 4],
  "action_items": [
    { "title": "Collect updates" },
    { "title": "Draft report" },
    { "title": "Submit for review" }
  ]
}
```

### Show Task

```http
GET /api/v1/tasks/{task}
```

Access:

- Admin/manager.
- Assigned employee.

Returns task details, assignees, creator, and action items.

### Update Task

```http
PATCH /api/v1/tasks/{task}
```

Access:

- Admin/manager can update task details, assignees, status, and action item definitions.
- Assigned employee can update status only through this endpoint.

Body for manager/admin:

```json
{
  "title": "Updated task title",
  "description": "Updated description.",
  "priority": "medium",
  "status": "in-progress",
  "due_date": "2026-07-05",
  "assigned_to": 3,
  "assignee_ids": [3, 4],
  "action_items": [
    { "id": 10, "title": "Updated existing item" },
    { "title": "New checklist item" }
  ]
}
```

Body for assigned employee status update:

```json
{
  "status": "in-progress"
}
```

### Delete Task

```http
DELETE /api/v1/tasks/{task}
```

Access: admin/manager.

Tasks are soft deleted.

### Update Task Action Item

```http
PATCH /api/v1/tasks/{task}/action-items/{actionItem}
```

Access: assigned employee, or admin through the admin gate.

Body:

```json
{
  "is_completed": true
}
```

When the final incomplete action item is marked complete, the task creator/manager is notified.

### Task History

```http
GET /api/v1/tasks/{task}/history
```

Access: same as task view access.

Returns status-change history for a single task.

## Reports

### Task Report

```http
GET /api/v1/reports/tasks
```

Access: admin/manager.

Query parameters:

| Name | Type | Notes |
| --- | --- | --- |
| `assigned_to` | integer | Filters workload and task counts |
| `created_by` | integer | Filters creator |
| `due_from` | date | Start of due-date range |
| `due_to` | date | End of due-date range |

Response includes:

- Total tasks
- Overdue tasks
- Status breakdown
- Priority breakdown
- Workload by assignee

## Audit Trails

### Global Audit Trails

```http
GET /api/v1/audit-trails
```

Access: admin.

Query parameters:

| Name | Type | Notes |
| --- | --- | --- |
| `status` | string | Filters new status |
| `changed_by` | integer | User who changed status |
| `from` | date | Changed on or after |
| `to` | date | Changed on or before |
| `search` | string | Task title search |
| `per_page` | integer | 1 to 100 |

Returns global task status changes, including task title, old status, new status, actor, and timestamp.

## Status Codes

Common responses:

| Status | Meaning |
| --- | --- |
| `200` | Successful read/update |
| `201` | Created |
| `204` | Deleted/logged out with no content |
| `401` | Missing or invalid authentication |
| `403` | Authenticated but not authorized |
| `404` | Record not found |
| `422` | Validation error |

## Notes For Reviewers

- Use `POST /api/v1/login` first to get a token.
- Use the seeded admin account for admin-only endpoints.
- Use the seeded manager account for task creation/report endpoints.
- Use the seeded employee account only after assigning tasks to that employee.
- If notifications use `MAIL_MAILER=log`, check `storage/logs/laravel.log`.
