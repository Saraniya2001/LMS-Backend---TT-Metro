<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can list courses
    }

    public function view(User $user, Course $course): bool
    {
        return true; // All authenticated users can view courses
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'admin' || $user->role?->name === 'instructor';
    }

    public function update(User $user, Course $course): bool
    {
        return $user->role?->name === 'admin' || $user->id === $course->instructor_id;
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->role?->name === 'admin' || $user->id === $course->instructor_id;
    }
}
