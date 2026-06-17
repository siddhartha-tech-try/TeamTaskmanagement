<?php

namespace App\Notifications;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly int $changedBy,
        public readonly ?TaskStatus $oldStatus,
        public readonly TaskStatus $newStatus,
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
        $changer = User::query()->find($this->changedBy);
        $oldStatus = $this->oldStatus?->value ?? 'not set';

        return (new MailMessage)
            ->subject('Task status updated: '.$this->task->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A task assigned to you has a status update.')
            ->line('Task: '.$this->task->title)
            ->line("Status: {$oldStatus} to {$this->newStatus->value}")
            ->line('Updated by: '.($changer?->name ?? 'System'))
            ->action('View task', url("/tasks/{$this->task->id}"));
    }
}
