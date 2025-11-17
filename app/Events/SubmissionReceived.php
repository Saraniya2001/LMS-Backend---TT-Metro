<?php

namespace App\Events;

use App\Models\Submission;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SubmissionReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Submission $submission;

    /**
     * Create a new event instance.
     */
    public function __construct(Submission $submission)
    {
        $this->submission = $submission;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            // Notify instructor privately
            new PrivateChannel('instructor.' . $this->submission->assignment->course->instructor_id),
            // Notify course channel for general updates
            new PresenceChannel('course.' . $this->submission->assignment->course_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'submission.received';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'submission' => [
                'id' => $this->submission->id,
                'submitted_at' => $this->submission->submitted_at->toISOString(),
                'is_late' => $this->submission->is_late,
            ],
            'student' => [
                'id' => $this->submission->user->id,
                'name' => $this->submission->user->name,
            ],
            'assignment' => [
                'id' => $this->submission->assignment->id,
                'title' => $this->submission->assignment->title,
            ],
            'course' => [
                'id' => $this->submission->assignment->course->id,
                'name' => $this->submission->assignment->course->name,
            ],
            'timestamp' => now()->toISOString(),
        ];
    }
}