<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class LungsurinNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    public string $title;
    public string $message;
    public string $type;
    public string $role;
    public string $url;
    public string $createdAt;

    /**
     * @param string $title
     * @param string $message
     * @param string $type chat|auction_new|auction_won|payment_due|payment_received|maintenance
     * @param string $role pelanggan|penjual|all
     * @param string $url
     */
    public function __construct(
        string $title,
        string $message,
        string $type,
        string $role,
        string $url
    ) {
        $this->title = $title;
        $this->message = $message;
        $this->type = $type;
        $this->role = $role;
        $this->url = $url;
        $this->createdAt = now()->toIso8601String();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->type,
            'role' => $this->role,
            'url' => $this->url,
            'created_at' => $this->createdAt,
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
