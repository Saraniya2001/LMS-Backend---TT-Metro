<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Events\NotificationSent;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send notification to a single user
     */
    public function sendToUser(User $user, string $type, string $title, string $message, ?string $link = null, ?int $relatedId = null): Notification
    {
        $notification = $user->notifications()->create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'related_id' => $relatedId,
            'is_read' => false,
        ]);

        // Dispatch real-time event
        event(new NotificationSent($notification));

        return $notification;
    }

    /**
     * Send notification to multiple users
     */
    public function sendToUsers(array $userIds, string $type, string $title, string $message, ?string $link = null, ?int $relatedId = null): array
    {
        $notifications = [];
        
        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if ($user) {
                $notifications[] = $this->sendToUser($user, $type, $title, $message, $link, $relatedId);
            }
        }

        return $notifications;
    }

    /**
     * Send notification to all users in a course
     */
    public function sendToCourse(int $courseId, string $type, string $title, string $message, ?string $link = null, ?int $relatedId = null): array
    {
        $course = \App\Models\Course::with('users')->find($courseId);
        
        if (!$course) {
            return [];
        }

        $userIds = $course->users->pluck('id')->toArray();
        
        return $this->sendToUsers($userIds, $type, $title, $message, $link, $relatedId);
    }

    /**
     * Send notification to all users with a specific role
     */
    public function sendToRole(string $roleName, string $type, string $title, string $message, ?string $link = null, ?int $relatedId = null): array
    {
        $role = \App\Models\Role::where('name', $roleName)->first();
        
        if (!$role) {
            return [];
        }

        $userIds = User::where('role_id', $role->id)->pluck('id')->toArray();
        
        return $this->sendToUsers($userIds, $type, $title, $message, $link, $relatedId);
    }

    /**
     * Send assignment-related notifications
     */
    public function notifyAssignmentCreated(\App\Models\Assignment $assignment): void
    {
        $this->sendToCourse(
            $assignment->course_id,
            'assignment_created',
            'New Assignment: ' . $assignment->title,
            'A new assignment "' . $assignment->title . '" has been created in ' . $assignment->course->name,
            '/assignments/' . $assignment->id,
            $assignment->id
        );
    }

    /**
     * Send submission-related notifications
     */
    public function notifySubmissionReceived(\App\Models\Submission $submission): void
    {
        // Notify instructor
        $instructor = $submission->assignment->course->instructor;
        if ($instructor) {
            $this->sendToUser(
                $instructor,
                'submission_received',
                'New Submission Received',
                $submission->user->name . ' submitted ' . $submission->assignment->title,
                '/submissions/' . $submission->id,
                $submission->id
            );
        }

        // Notify student of successful submission
        $this->sendToUser(
            $submission->user,
            'submission_confirmed',
            'Submission Confirmed',
            'Your submission for ' . $submission->assignment->title . ' has been received',
            '/submissions/' . $submission->id,
            $submission->id
        );
    }

    /**
     * Send grading notifications
     */
    public function notifySubmissionGraded(\App\Models\Submission $submission): void
    {
        $this->sendToUser(
            $submission->user,
            'submission_graded',
            'Assignment Graded',
            'Your submission for ' . $submission->assignment->title . ' has been graded',
            '/submissions/' . $submission->id,
            $submission->id
        );
    }

    /**
     * Send announcement notifications
     */
    public function notifyAnnouncementCreated(\App\Models\Announcement $announcement): void
    {
        $this->sendToCourse(
            $announcement->course_id,
            'announcement_created',
            'New Announcement: ' . $announcement->title,
            $announcement->content,
            '/announcements/' . $announcement->id,
            $announcement->id
        );
    }

    /**
     * Send enrollment notifications
     */
    public function notifyEnrollmentCreated(\App\Models\Enrollment $enrollment): void
    {
        // Notify student
        $this->sendToUser(
            $enrollment->user,
            'enrollment_confirmed',
            'Enrollment Confirmed',
            'You have been successfully enrolled in ' . $enrollment->course->name,
            '/courses/' . $enrollment->course_id,
            $enrollment->course_id
        );

        // Notify instructor
        $instructor = $enrollment->course->instructor;
        if ($instructor) {
            $this->sendToUser(
                $instructor,
                'new_enrollment',
                'New Student Enrolled',
                $enrollment->user->name . ' has enrolled in ' . $enrollment->course->name,
                '/courses/' . $enrollment->course_id . '/enrollments',
                $enrollment->course_id
            );
        }
    }

    /**
     * Send system notifications
     */
    public function sendSystemNotification(string $type, string $title, string $message, ?string $link = null): array
    {
        $userIds = User::pluck('id')->toArray();
        
        return $this->sendToUsers($userIds, $type, $title, $message, $link);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Notification $notification): Notification
    {
        if (!$notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return $notification;
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(User $user): int
    {
        return $user->notifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Get unread notification count for user
     */
    public function getUnreadCount(User $user): int
    {
        return $user->notifications()->where('is_read', false)->count();
    }

    /**
     * Clean up old notifications (older than 30 days)
     */
    public function cleanupOldNotifications(): int
    {
        return Notification::where('created_at', '<', now()->subDays(30))->delete();
    }

}
