<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MaintenanceNotificationBroadcast implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $title;
    public string $message;
    public string $type = 'maintenance';
    public string $role = 'all';
    public string $url;
    public string $created_at;

    public function __construct(string $title, string $message, string $url = '/')
    {
        $this->title = $title;
        $this->message = $message;
        $this->url = $url;
        $this->created_at = now()->toIso8601String();
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('maintenance'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'maintenance.notification';
    }
}
