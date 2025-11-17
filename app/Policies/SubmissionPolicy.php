<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can list submissions
    }

    public function view(User $user, Submission $submission): bool
    {
        // Users can view their own submissions, or instructors/admins can view all
        return $user->id === $submission->user_id ||
               $user->role?->name === 'admin' ||
               $user->id === $submission->assignment->course->instructor_id;
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'student';
    }

    public function update(User $user, Submission $submission): bool
    {
        // Students can update their own submissions (if not graded), instructors can update grades
        return ($user->id === $submission->user_id && !$submission->graded_at) ||
               $user->role?->name === 'admin' ||
               $user->id === $submission->assignment->course->instructor_id;
    }

    public function delete(User $user, Submission $submission): bool
    {
        // Students can delete their own submissions (if not graded), admins/instructors can delete any
        return ($user->id === $submission->user_id && !$submission->graded_at) ||
               $user->role?->name === 'admin' ||
               $user->id === $submission->assignment->course->instructor_id;
    }
}
