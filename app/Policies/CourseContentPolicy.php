<?php

namespace App\Policies;

use App\Models\CourseContent;
use App\Models\User;

class CourseContentPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can list course contents
    }

    public function view(User $user, CourseContent $courseContent): bool
    {
        // Users can view if they're enrolled in the course or are the instructor/admin
        return $user->role?->name === 'admin' || 
               $user->id === $courseContent->course->instructor_id ||
               $courseContent->course->users()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'admin' || $user->role?->name === 'instructor';
    }

    public function update(User $user, CourseContent $courseContent): bool
    {
        return $user->role?->name === 'admin' || $user->id === $courseContent->course->instructor_id;
    }

    public function delete(User $user, CourseContent $courseContent): bool
    {
        return $user->role?->name === 'admin' || $user->id === $courseContent->course->instructor_id;
    }
}