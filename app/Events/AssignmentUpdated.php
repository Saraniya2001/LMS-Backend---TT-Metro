<?php

namespace App\Events;

use App\Models\Assignment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AssignmentUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Assignment $assignment;
    public string $action;

    /**
     * Create a new event instance.
     */
    public function __construct(Assignment $assignment, string $action = 'updated')
    {
        $this->assignment = $assignment;
        $this->action = $action;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('course.' . $this->assignment->course_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'assignment.' . $this->action;
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'assignment' => [
                'id' => $this->assignment->id,
                'title' => $this->assignment->title,
                'due_date' => $this->assignment->due_date?->toISOString(),
                'total_points' => $this->assignment->total_points,
                'is_published' => $this->assignment->is_published,
            ],
            'course' => [
                'id' => $this->assignment->course->id,
                'name' => $this->assignment->course->name,
            ],
            'action' => $this->action,
            'timestamp' => now()->toISOString(),
        ];
    }
}