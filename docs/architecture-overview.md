# Architecture Overview

This document explains how the application is organized and where the main responsibilities live.

## High-Level Stack

- Laravel 12 backend.
- Laravel Sanctum for API authentication.
- Spatie Laravel Permission for roles.
- Laravel policies/gates for authorization.
- Laravel Events, Listeners, Observers, and Notifications for audit and mail workflows.
- Database queue for async notification delivery.
- Inertia React frontend.
- Tailwind CSS and shadcn/ui-style components.
- PHPUnit, Pint, Prettier, ESLint, and Vite for quality checks.

## Main Domains

### Users And Roles

Core files:

- `app/Models/User.php`
- `app/Enums/UserRole.php`
- `app/Policies/UserPolicy.php`
- `app/Services/Users/UserService.php`
- `app/Repositories/UserRepository.php`
- `app/Http/Controllers/UserManagementController.php`
- `app/Http/Controllers/Api/V1/UserController.php`

Behavior:

- Roles are `admin`, `manager`, and `employee`.
- Admin has global access through `Gate::before` in `AppServiceProvider`.
- User management is otherwise controlled by `UserPolicy`.
- Public registration creates an unapproved employee.
- Admin-created users are approved immediately.
- Admin approves pending users as manager or employee.

### Tasks

Core files:

- `app/Models/Task.php`
- `app/Enums/TaskPriority.php`
- `app/Enums/TaskStatus.php`
- `app/Policies/TaskPolicy.php`
- `app/Services/Tasks/TaskService.php`
- `app/Repositories/TaskRepository.php`
- `app/Http/Controllers/TaskManagementController.php`
- `app/Http/Controllers/Api/V1/TaskController.php`

Behavior:

- Admin/manager can create and manage tasks.
- Employee can view assigned tasks.
- Employee can update assigned task status.
- Task deletion uses soft deletes.
- Additional assignees are stored in `task_assignees`.
- Task creation/update goes through `TaskService` so assignees, action items, audit context, and notifications stay centralized.

### Action Items

Core files:

- `app/Models/TaskActionItem.php`
- `app/Http/Controllers/TaskActionItemController.php`
- `app/Http/Controllers/Api/V1/TaskActionItemController.php`
- `app/Http/Requests/Api/UpdateTaskActionItemRequest.php`
- `app/Notifications/TaskChecklistCompletedNotification.php`
- `app/Events/TaskChecklistCompleted.php`
- `app/Listeners/SendTaskChecklistCompletedNotification.php`

Behavior:

- Managers/admins define checklist items when creating or editing tasks.
- Assigned employees mark action items complete/incomplete.
- Completion metadata is stored on each item.
- When all action items are completed, the task creator/manager is notified.
- The manager can then review the task and update its status.

### Audit Trails And Status History

Core files:

- `app/Models/TaskStatusHistory.php`
- `app/Observers/TaskObserver.php`
- `app/Events/TaskStatusChanged.php`
- `app/Listeners/CreateTaskStatusHistory.php`
- `app/Http/Controllers/AuditTrailController.php`
- `app/Http/Controllers/Api/V1/AuditTrailController.php`

Behavior:

- `TaskObserver` detects status changes.
- `TaskAuditContext` keeps track of the user performing the task update.
- `TaskStatusChanged` is dispatched when status changes.
- `CreateTaskStatusHistory` writes the history row.
- Admin can view all audit trails.
- Per-task history is available from task details and API.

### Reports

Core files:

- `app/Http/Controllers/Api/V1/TaskReportController.php`
- `app/Services/Reports/TaskReportService.php`
- `app/Repositories/TaskReportRepository.php`

Behavior:

- Admin/manager can view task reports.
- Reports summarize total, overdue, status breakdown, priority breakdown, and workload.
- Workload counts primary and additional assignees.

## Backend Structure

### Controllers

Controllers handle HTTP-specific work:

- Authorization checks.
- Request validation through Form Requests or inline validation.
- Returning API resources, redirects, or Inertia pages.

Important controllers:

- `AuthController`
- `UserController`
- `TaskController`
- `TaskActionItemController`
- `TaskReportController`
- `AuditTrailController`
- `DashboardController`

### Services

Services hold business behavior:

- `TaskService` handles task creation, updates, assignee syncing, action item syncing, status audit context, and checklist completion.
- `UserService` handles creating, approving, updating, and deleting users.
- `TaskReportService` builds report data.

### Repositories

Repositories hold query details:

- `TaskRepository`
- `UserRepository`
- `TaskReportRepository`
- Role repository/service for role listing.

### Form Requests

Form Requests validate and authorize API/web payloads:

- `StoreTaskRequest`
- `UpdateTaskRequest`
- `UpdateTaskActionItemRequest`
- `StoreUserRequest`
- `UpdateUserRequest`
- `ApproveUserRequest`
- `IndexTaskRequest`
- `IndexUserRequest`

### API Resources

Resources shape JSON responses:

- `TaskResource`
- `TaskActionItemResource`
- `TaskStatusHistoryResource`
- `UserResource`
- `RoleResource`

## Frontend Structure

### Layout And Navigation

Core files:

- `resources/js/layouts/app-layout.tsx`
- `resources/js/components/app-sidebar.tsx`
- `resources/js/components/app-header.tsx`

Navigation is role-aware:

- All approved users see Dashboard and Task Management.
- Admin sees Audit Trails and User Management.
- Managers do not see User Management.

### Main Pages

Task pages:

- `resources/js/pages/tasks/index.tsx`
- `resources/js/pages/tasks/create.tsx`
- `resources/js/pages/tasks/edit.tsx`
- `resources/js/pages/tasks/show.tsx`

User pages:

- `resources/js/pages/users/index.tsx`
- `resources/js/pages/users/create.tsx`
- `resources/js/pages/users/edit.tsx`

Admin audit page:

- `resources/js/pages/audit-trails/index.tsx`

Dashboard:

- `resources/js/pages/dashboard.tsx`

Auth pages:

- `resources/js/pages/auth/*`

## Database Overview

Important tables:

- `users`
- `roles`
- `model_has_roles`
- `personal_access_tokens`
- `tasks`
- `task_assignees`
- `task_action_items`
- `task_status_histories`
- `jobs`
- `cache`
- `sessions`

Key relationships:

- User has many created tasks.
- User has many primary assigned tasks.
- User belongs to many task assignments through `task_assignees`.
- User has many completed action items.
- Task belongs to creator.
- Task belongs to primary assignee.
- Task belongs to many additional assignees.
- Task has many action items.
- Task has many status histories.

## Authorization Summary

Admin:

- Full access through `Gate::before`.
- Can manage users, tasks, audit trails, reports, roles.

Manager:

- Can manage tasks.
- Can view task reports.
- Cannot manage users.
- Can view task detail pages.

Employee:

- Can view assigned tasks only.
- Can update assigned task status.
- Can check/uncheck action items on assigned tasks.
- Cannot create/manage tasks or users.

Unapproved user:

- Can authenticate.
- Blocked from protected web/API features.
- Redirected to pending approval in the web UI.

## Notification Flow

Notifications are queued mail notifications.

Task assignment:

1. `TaskService` creates/updates assignees.
2. `TaskAssigned` event is dispatched.
3. `SendTaskAssignedNotification` sends `TaskAssignedNotification`.

Task status update:

1. `TaskObserver` detects a status change.
2. `TaskStatusChanged` event is dispatched.
3. `CreateTaskStatusHistory` writes audit history.
4. `SendTaskStatusUpdatedNotification` sends email to the primary assignee.

Checklist completion:

1. Employee marks an action item complete.
2. `TaskService` checks whether the full checklist is now complete.
3. `TaskChecklistCompleted` event is dispatched.
4. `SendTaskChecklistCompletedNotification` notifies the task creator/manager.

## Testing Strategy

Tests are primarily feature tests because the assessment focuses on behavior:

- API authentication and RBAC.
- User approval and management.
- Task CRUD and permissions.
- Task checklist behavior.
- Notifications.
- Audit trails.
- Reports.
- Dashboard access.
- Web/Inertia page props.
- Database schema and relationships.

Run all tests:

```bash
php artisan test
```

## CI

GitHub Actions workflows:

- `.github/workflows/tests.yml`
- `.github/workflows/lint.yml`

The workflows install PHP and Node dependencies, build assets, run tests, and check formatting/lint rules.
