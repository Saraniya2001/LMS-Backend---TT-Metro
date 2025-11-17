<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can list assignments
    }

    public function view(User $user, Assignment $assignment): bool
    {
        // Users can view if they're enrolled in the course or are the instructor/admin
        return $user->role?->name === 'admin' || 
               $user->id === $assignment->course->instructor_id ||
               $assignment->course->users()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'admin' || $user->role?->name === 'instructor';
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $user->role?->name === 'admin' || $user->id === $assignment->course->instructor_id;
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $user->role?->name === 'admin' || $user->id === $assignment->course->instructor_id;
    }
}
