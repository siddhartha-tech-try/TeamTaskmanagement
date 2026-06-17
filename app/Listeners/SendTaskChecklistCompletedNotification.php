<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\TaskChecklistCompleted;
use App\Models\User;
use App\Notifications\TaskChecklistCompletedNotification;

class SendTaskChecklistCompletedNotification
{
    public function handle(TaskChecklistCompleted $event): void
    {
        $task = $event->task->loadMissing('createdBy.roles');
        $creator = $task->createdBy;

        if ($creator && $creator->isApproved() && ($creator->isManager() || $creator->isAdmin())) {
            $creator->notify(new TaskChecklistCompletedNotification($task, $event->completedBy));

            return;
        }

        User::query()
            ->whereHas('roles', function ($query): void {
                $query
                    ->where('name', UserRole::Manager->value)
                    ->where('guard_name', UserRole::guardName());
            })
            ->where('is_approved', true)
            ->whereKeyNot($event->completedBy)
            ->get()
            ->each(fn (User $manager) => $manager->notify(
                new TaskChecklistCompletedNotification($task, $event->completedBy),
            ));
    }
}
