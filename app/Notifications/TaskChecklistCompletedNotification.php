<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskChecklistCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly int $completedBy,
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
        $employee = User::query()->find($this->completedBy);

        return (new MailMessage)
            ->subject('Task checklist completed: '.$this->task->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('All action items have been marked done.')
            ->line('Task: '.$this->task->title)
            ->line('Completed by: '.($employee?->name ?? 'System'))
            ->action('View task', url("/tasks/{$this->task->id}"));
    }
}
