<?php

namespace App\Broadcasting;

use App\Models\Course;
use App\Models\User;

class CourseChannel
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user, int $courseId): array|bool
    {
        $course = Course::find($courseId);
        
        if (!$course) {
            return false;
        }

        // Check if user is enrolled in the course, is the instructor, or is an admin
        $isEnrolled = $course->users()->where('user_id', $user->id)->exists();
        $isInstructor = $user->id === $course->instructor_id;
        $isAdmin = $user->role?->name === 'admin';

        if ($isEnrolled || $isInstructor || $isAdmin) {
            return [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'course_id' => $courseId,
                'course_name' => $course->name,
            ];
        }

        return false;
    }
}