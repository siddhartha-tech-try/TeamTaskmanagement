# Feature List

This project is a Laravel task management system with REST APIs and an Inertia React frontend. It supports role-based task assignment, employee progress tracking, audit trails, reports, and queued notifications.

## Authentication

- Public registration and login.
- Laravel Sanctum token authentication for API clients.
- Web authentication through Laravel/Inertia auth screens.
- Authenticated logout for API and web users.
- Unapproved users can log in but are redirected to the pending approval screen and blocked from protected features.

## Role-Based Access Control

- Uses Spatie Laravel Permission with `admin`, `manager`, and `employee` roles.
- Admin has application-wide access through a Laravel Gate override.
- Manager can create, assign, update, monitor, and delete tasks.
- Employee can view assigned tasks and update progress/checklist items on assigned tasks.
- User management is admin-only.
- Admin user accounts are seeded and are not listed in the user-management screen.

## User Management

- Admin can list non-admin users.
- Admin can create users; admin-created users are approved immediately.
- Public self-registration creates an unapproved employee account.
- Admin can approve pending users as either manager or employee.
- Admin can update non-admin user details and roles.
- Admin can delete non-admin users.
- Managers and employees cannot access user management.

## Dashboard

- Role-aware dashboard summary.
- Task totals by status.
- Overdue and due-this-week task counts.
- Recent task and due-soon task lists.
- Admin-only pending/active user summary.
- Admin pending-user preview.

## Task Management

- Task CRUD for admins/managers.
- Soft delete for tasks.
- Employees can view only tasks assigned to them as primary or additional assignees.
- Managers/admins can view all tasks.
- Task fields:
  - Title
  - Description
  - Priority: `low`, `medium`, `high`
  - Status: `pending`, `in-progress`, `completed`
  - Due date
  - Primary assignee
  - Additional assignees
  - Creator
- Task list filters:
  - Search
  - Status
  - Priority
- Task table actions:
  - View task details
  - Edit task
  - Soft delete task

## Task Details

- Dedicated task detail page at `/tasks/{task}`.
- Shows status, priority, description, assignees, creator, due date, last update time, checklist progress, and status history.
- Managers/admins can open edit from the detail page.
- Employees can update checklist items directly from the detail page when assigned to the task.

## Action Items / Checklist

- Managers/admins can add checklist action items during task creation.
- Managers/admins can edit checklist action items from the task edit page.
- Assigned employees can mark checklist items complete/incomplete.
- Completion metadata is stored:
  - Completion flag
  - Completed by
  - Completed at
- Checklist progress is visible in the task list and detail page.
- When every checklist item is completed, the task creator/manager is notified so they can review and update task status.

## Task Status History

- Task status changes are tracked automatically through an observer/event/listener flow.
- Stores:
  - Task
  - Previous status
  - New status
  - User who changed the status
  - Timestamp
- Per-task history endpoint and task detail history view are available.

## Audit Trails

- Admin-only audit-trail page at `/audit-trails`.
- Admin-only audit-trail API endpoint at `/api/v1/audit-trails`.
- Shows all task status changes across the system.
- Supports filters:
  - Task title search
  - New status
  - Actor
  - From date
  - To date
- Soft-deleted task titles remain visible in audit trails.

## Reports

- Task report API at `/api/v1/reports/tasks`.
- Admin/manager access.
- Includes:
  - Total task count
  - Overdue count
  - Breakdown by status
  - Breakdown by priority
  - Workload by assigned user
- Supports filters:
  - Assigned user
  - Creator
  - Due date from
  - Due date to

## Notifications

Queued mail notifications are sent when:

- A task is assigned.
- A task is reassigned.
- A task status changes.
- All checklist action items are completed.

Notifications use Laravel queues and are safe for local development with `MAIL_MAILER=log`.

## API Layer

- Versioned API routes under `/api/v1`.
- Form Request validation.
- Laravel API Resources.
- Proper authorization through policies/gates.
- Sanctum bearer-token authentication.
- JSON responses with standard HTTP status codes.

## Database Design

- Migrations only; no raw SQL setup.
- Normalized task, user, role, assignment, checklist, and status-history tables.
- Foreign key constraints.
- Soft deletes for tasks.
- Indexes on task status-history and checklist tables for common lookup patterns.

## Frontend

- Inertia React frontend.
- Tailwind CSS styling.
- shadcn/ui-style components.
- Role-aware navigation.
- Dashboard, task list, task create/edit/details, user management, audit trail, auth, and settings screens.

## Quality And CI

- PHPUnit feature and unit test coverage.
- Laravel Pint for PHP formatting.
- Prettier for frontend formatting.
- ESLint for TypeScript/React linting.
- Vite production build verification.
- GitHub Actions workflows for tests and linting.
