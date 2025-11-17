<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseContent;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        $roles = collect(['admin', 'instructor', 'student'])->mapWithKeys(function ($name) {
            return [$name => Role::firstOrCreate(['name' => $name], [
                'display_name' => ucfirst($name),
                'description' => ucfirst($name) . ' role',
                'permissions' => [],
            ])];
        });

        // Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => Hash::make('password'), 'role_id' => $roles['admin']->id]
        );
        UserProfile::firstOrCreate(['user_id' => $admin->id], UserProfile::factory()->make()->toArray());

        $instructors = User::factory()->count(3)->create(['role_id' => $roles['instructor']->id]);
        $instructors->each(function (User $u) {
            $u->profile()->create(UserProfile::factory()->make()->toArray());
        });

        $students = User::factory()->count(15)->create(['role_id' => $roles['student']->id]);
        $students->each(function (User $u) {
            $u->profile()->create(UserProfile::factory()->make()->toArray());
        });

        // Courses
        $courses = collect();
        foreach ($instructors as $instructor) {
            $newCourses = Course::factory()->count(2)->make()->each(function (Course $c) use ($instructor) {
                $c->instructor_id = $instructor->id;
                $c->save();
            });
            $courses = $courses->merge($newCourses);
        }

        // Enroll students
        foreach ($courses as $course) {
            $students->random(8)->each(function (User $student) use ($course) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                ], Enrollment::factory()->make()->toArray());
            });
        }

        // Course contents, assignments, announcements
        foreach ($courses as $course) {
            CourseContent::factory()->count(5)->create(['course_id' => $course->id]);
            $assignments = Assignment::factory()->count(3)->create(['course_id' => $course->id]);
            Announcement::factory()->count(2)->create([
                'course_id' => $course->id,
                'user_id' => $course->instructor_id,
            ]);

            // Submissions for each assignment by enrolled students
            $enrolledStudentIds = $course->enrollments()->pluck('user_id');
            foreach ($assignments as $assignment) {
                foreach ($enrolledStudentIds as $studentId) {
                    Submission::factory()->create([
                        'assignment_id' => $assignment->id,
                        'user_id' => $studentId,
                        'graded_by' => $course->instructor_id,
                    ]);
                }
            }
        }

        // Notifications for students
        foreach ($students as $student) {
            Notification::factory()->count(3)->create(['user_id' => $student->id]);
        }
    }
}


