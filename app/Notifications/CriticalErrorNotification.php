<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CriticalErrorNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url("/tasks/{$this->task->id}");

        return (new MailMessage)
            ->error()
            ->subject("[CRITICAL ALERT] WordPress Site Exception: {$this->task->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A critical error was automatically logged from the WordPress website.")
            ->line("**Source URL:** " . ($this->task->url ?? 'N/A'))
            ->line("**Error Message:** {$this->task->description}")
            ->action('View Task in CRM', $url)
            ->line('Please investigate and assign a developer immediately.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'priority' => $this->task->priority,
            'url' => $this->task->url,
        ];
    }
}
