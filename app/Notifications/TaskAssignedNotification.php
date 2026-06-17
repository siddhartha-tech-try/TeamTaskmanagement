<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly int $assignedBy,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $assigner = User::query()->find($this->assignedBy);

        return (new MailMessage)
            ->subject('Task assigned: '.$this->task->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A task has been assigned to you.')
            ->line('Task: '.$this->task->title)
            ->line('Priority: '.$this->task->priority->value)
            ->line('Due date: '.$this->task->due_date?->toDateString())
            ->line('Assigned by: '.($assigner?->name ?? 'System'))
            ->action('View task', url("/tasks/{$this->task->id}"));
    }
}
