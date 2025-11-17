<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request)
    {
        $this->authorize('viewAny', Course::class);
        
        $courses = Course::with('instructor')
            ->when($request->query('status'), fn($q, $status) => $q->where('status', $status))
            ->paginate(15);
        return response()->json($courses);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Course::class);
        
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:courses,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'credits' => ['nullable', 'integer', 'min:0'],
            'instructor_id' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', Rule::in(['active','inactive','archived'])],
            'thumbnail' => ['nullable', 'string', 'max:255'],
        ]);
        $course = Course::create($validated);
        return response()->json($course->load('instructor'), Response::HTTP_CREATED);
    }

    public function show(Course $course)
    {
        $this->authorize('view', $course);
        
        return response()->json($course->load(['instructor','enrollments','assignments','announcements']));
    }

    public function update(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        
        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('courses','code')->ignore($course->id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'credits' => ['nullable', 'integer', 'min:0'],
            'instructor_id' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', Rule::in(['active','inactive','archived'])],
            'thumbnail' => ['nullable', 'string', 'max:255'],
        ]);
        $course->update($validated);
        return response()->json($course->load('instructor'));
    }

    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);
        
        $course->delete();
        return response()->noContent();
    }

    public function analytics(Course $course)
    {
        $this->authorize('view', $course);

        // Get enrollment statistics
        $enrollmentStats = [
            'total_enrolled' => $course->enrollments()->count(),
            'active_enrollments' => $course->enrollments()->where('status', 'enrolled')->count(),
            'completed_enrollments' => $course->enrollments()->where('status', 'completed')->count(),
            'dropped_enrollments' => $course->enrollments()->where('status', 'dropped')->count(),
            'failed_enrollments' => $course->enrollments()->where('status', 'failed')->count(),
        ];

        // Get grade statistics
        $gradeStats = $course->enrollments()
            ->whereNotNull('final_grade')
            ->selectRaw('
                AVG(final_grade) as average_grade,
                MIN(final_grade) as min_grade,
                MAX(final_grade) as max_grade,
                COUNT(*) as graded_count
            ')
            ->first();

        // Get assignment statistics
        $assignmentStats = [
            'total_assignments' => $course->assignments()->count(),
            'published_assignments' => $course->assignments()->where('is_published', true)->count(),
            'total_submissions' => $course->assignments()->withCount('submissions')->get()->sum('submissions_count'),
            'graded_submissions' => $course->assignments()
                ->join('submissions', 'assignments.id', '=', 'submissions.assignment_id')
                ->whereNotNull('submissions.grade')
                ->count(),
        ];

        // Get content statistics
        $contentStats = [
            'total_contents' => $course->courseContents()->count(),
            'published_contents' => $course->courseContents()->where('is_published', true)->count(),
            'contents_by_type' => $course->courseContents()
                ->selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type'),
        ];

        // Get announcement statistics
        $announcementStats = [
            'total_announcements' => $course->announcements()->count(),
            'pinned_announcements' => $course->announcements()->where('is_pinned', true)->count(),
        ];

        // Get recent activity (last 30 days)
        $recentActivity = [
            'new_enrollments' => $course->enrollments()
                ->where('enrolled_at', '>=', now()->subDays(30))
                ->count(),
            'new_submissions' => $course->assignments()
                ->join('submissions', 'assignments.id', '=', 'submissions.assignment_id')
                ->where('submissions.submitted_at', '>=', now()->subDays(30))
                ->count(),
            'new_announcements' => $course->announcements()
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
        ];

        return response()->json([
            'course_id' => $course->id,
            'course_name' => $course->name,
            'enrollment_stats' => $enrollmentStats,
            'grade_stats' => $gradeStats,
            'assignment_stats' => $assignmentStats,
            'content_stats' => $contentStats,
            'announcement_stats' => $announcementStats,
            'recent_activity' => $recentActivity,
            'generated_at' => now()->toISOString(),
        ]);
    }

    public function enrollmentStats(Course $course)
    {
        $this->authorize('view', $course);

        // Get detailed enrollment statistics
        $statusBreakdown = $course->enrollments()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Get enrollment trends (last 12 months)
        $enrollmentTrends = $course->enrollments()
            ->selectRaw('
                DATE_FORMAT(enrolled_at, "%Y-%m") as month,
                COUNT(*) as enrollments
            ')
            ->where('enrolled_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Get completion rates by month
        $completionTrends = $course->enrollments()
            ->selectRaw('
                DATE_FORMAT(completed_at, "%Y-%m") as month,
                COUNT(*) as completions
            ')
            ->where('completed_at', '>=', now()->subMonths(12))
            ->whereNotNull('completed_at')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Get grade distribution
        $gradeDistribution = $course->enrollments()
            ->whereNotNull('final_grade')
            ->selectRaw('
                CASE 
                    WHEN final_grade >= 90 THEN "A (90-100)"
                    WHEN final_grade >= 80 THEN "B (80-89)"
                    WHEN final_grade >= 70 THEN "C (70-79)"
                    WHEN final_grade >= 60 THEN "D (60-69)"
                    ELSE "F (0-59)"
                END as grade_range,
                COUNT(*) as count
            ')
            ->groupBy('grade_range')
            ->pluck('count', 'grade_range');

        return response()->json([
            'course_id' => $course->id,
            'course_name' => $course->name,
            'status_breakdown' => $statusBreakdown,
            'enrollment_trends' => $enrollmentTrends,
            'completion_trends' => $completionTrends,
            'grade_distribution' => $gradeDistribution,
            'generated_at' => now()->toISOString(),
        ]);
    }
}
