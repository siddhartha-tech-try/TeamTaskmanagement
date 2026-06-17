<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Events\TaskAssigned;
use App\Events\TaskChecklistCompleted;
use App\Events\TaskStatusChanged;
use App\Listeners\CreateTaskStatusHistory;
use App\Listeners\SendTaskAssignedNotification;
use App\Listeners\SendTaskChecklistCompletedNotification;
use App\Listeners\SendTaskStatusUpdatedNotification;
use App\Models\Task;
use App\Models\User;
use App\Observers\TaskObserver;
use App\Policies\TaskPolicy;
use App\Policies\UserPolicy;
use App\Services\Tasks\TaskAuditContext;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TaskAuditContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Task::observe(TaskObserver::class);

        Event::listen(
            TaskStatusChanged::class,
            CreateTaskStatusHistory::class,
        );
        Event::listen(
            TaskStatusChanged::class,
            SendTaskStatusUpdatedNotification::class,
        );
        Event::listen(
            TaskAssigned::class,
            SendTaskAssignedNotification::class,
        );
        Event::listen(
            TaskChecklistCompleted::class,
            SendTaskChecklistCompletedNotification::class,
        );

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole(UserRole::Admin->value) ? true : null;
        });
    }
}
