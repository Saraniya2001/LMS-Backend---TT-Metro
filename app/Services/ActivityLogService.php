<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /**
     * Log authentication activities
     */
    public function logAuthActivity(string $action, User $user, Request $request): ActivityLog
    {
        return $this->logActivity($user, $action, 'User', $user->id, $request);
    }

    /**
     * Log CRUD activities
     */
    public function logCrudActivity(string $action, string $model, int $modelId, ?User $user = null, ?Request $request = null): ActivityLog
    {
        $user = $user ?? Auth::user();
        
        if (!$user) {
            throw new \Exception('User must be authenticated to log activity');
        }

        return $this->logActivity($user, $action, $model, $modelId, $request);
    }

    /**
     * Log system activities
     */
    public function logSystemActivity(string $action, string $model, int $modelId, ?string $description = null, ?User $user = null, ?Request $request = null): ActivityLog
    {
        $user = $user ?? Auth::user();
        
        if (!$user) {
            throw new \Exception('User must be authenticated to log activity');
        }

        $log = $this->logActivity($user, $action, $model, $modelId, $request);
        
        if ($description) {
            $log->update(['description' => $description]);
        }

        return $log;
    }

    /**
     * Log course-related activities
     */
    public function logCourseActivity(string $action, int $courseId, ?User $user = null, ?Request $request = null): ActivityLog
    {
        $user = $user ?? Auth::user();
        
        if (!$user) {
            throw new \Exception('User must be authenticated to log activity');
        }

        return $this->logActivity($user, $action, 'Course', $courseId, $request);
    }

    /**
     * Log assignment-related activities
     */
    public function logAssignmentActivity(string $action, int $assignmentId, ?User $user = null, ?Request $request = null): ActivityLog
    {
        $user = $user ?? Auth::user();
        
        if (!$user) {
            throw new \Exception('User must be authenticated to log activity');
        }

        return $this->logActivity($user, $action, 'Assignment', $assignmentId, $request);
    }

    /**
     * Log submission-related activities
     */
    public function logSubmissionActivity(string $action, int $submissionId, ?User $user = null, ?Request $request = null): ActivityLog
    {
        $user = $user ?? Auth::user();
        
        if (!$user) {
            throw new \Exception('User must be authenticated to log activity');
        }

        return $this->logActivity($user, $action, 'Submission', $submissionId, $request);
    }

    /**
     * Core activity logging method
     */
    private function logActivity(User $user, string $action, string $model, int $modelId, ?Request $request = null): ActivityLog
    {
        $ipAddress = $request ? $request->ip() : null;
        $userAgent = $request ? $request->userAgent() : null;

        return ActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'model' => $model,
            'model_id' => $modelId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Get user activity logs
     */
    public function getUserActivityLogs(User $user, int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return $user->activityLogs()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get activity logs by model
     */
    public function getModelActivityLogs(string $model, int $modelId, int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return ActivityLog::where('model', $model)
            ->where('model_id', $modelId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get system-wide activity logs
     */
    public function getSystemActivityLogs(int $limit = 100): \Illuminate\Database\Eloquent\Collection
    {
        return ActivityLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get activity statistics
     */
    public function getActivityStats(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $stats = [
            'total_activities' => ActivityLog::where('created_at', '>=', $startDate)->count(),
            'unique_users' => ActivityLog::where('created_at', '>=', $startDate)->distinct('user_id')->count(),
            'activities_by_action' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->pluck('count', 'action'),
            'activities_by_model' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('model, COUNT(*) as count')
                ->groupBy('model')
                ->pluck('count', 'model'),
            'daily_activities' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date'),
        ];

        return $stats;
    }

    /**
     * Get user activity summary
     */
    public function getUserActivitySummary(User $user, int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $summary = [
            'total_activities' => $user->activityLogs()->where('created_at', '>=', $startDate)->count(),
            'activities_by_action' => $user->activityLogs()
                ->where('created_at', '>=', $startDate)
                ->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->pluck('count', 'action'),
            'activities_by_model' => $user->activityLogs()
                ->where('created_at', '>=', $startDate)
                ->selectRaw('model, COUNT(*) as count')
                ->groupBy('model')
                ->pluck('count', 'model'),
            'last_activity' => $user->activityLogs()->latest()->first(),
            'most_active_day' => $user->activityLogs()
                ->where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('count', 'desc')
                ->first(),
        ];

        return $summary;
    }

    /**
     * Clean up old activity logs
     */
    public function cleanupOldLogs(int $days = 90): int
    {
        return ActivityLog::where('created_at', '<', now()->subDays($days))->delete();
    }

    /**
     * Get suspicious activities
     */
    public function getSuspiciousActivities(int $days = 7): \Illuminate\Database\Eloquent\Collection
    {
        $startDate = now()->subDays($days);

        // Activities from unusual IP addresses
        $unusualIPs = ActivityLog::where('created_at', '>=', $startDate)
            ->selectRaw('ip_address, COUNT(*) as count')
            ->groupBy('ip_address')
            ->having('count', '>', 10)
            ->pluck('ip_address');

        // Failed login attempts
        $failedLogins = ActivityLog::where('created_at', '>=', $startDate)
            ->where('action', 'login_failed')
            ->get();

        // Multiple actions from same IP in short time
        $rapidActions = ActivityLog::where('created_at', '>=', $startDate)
            ->whereIn('ip_address', $unusualIPs)
            ->get();

        return $failedLogins->merge($rapidActions);
    }

    /**
     * Get system activity summary
     */
    public function getSystemActivitySummary(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_activities' => ActivityLog::where('created_at', '>=', $startDate)->count(),
            'unique_users' => ActivityLog::where('created_at', '>=', $startDate)->distinct('user_id')->count(),
            'activities_by_action' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->pluck('count', 'action'),
            'activities_by_model' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('model, COUNT(*) as count')
                ->groupBy('model')
                ->pluck('count', 'model'),
            'daily_activities' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date'),
        ];
    }

    /**
     * Get course activity summary
     */
    public function getCourseActivitySummary(int $courseId, int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'course_id' => $courseId,
            'total_activities' => ActivityLog::where('created_at', '>=', $startDate)
                ->where('model', 'Course')
                ->where('model_id', $courseId)
                ->count(),
            'activities_by_action' => ActivityLog::where('created_at', '>=', $startDate)
                ->where('model', 'Course')
                ->where('model_id', $courseId)
                ->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->pluck('count', 'action'),
            'most_active_users' => ActivityLog::where('created_at', '>=', $startDate)
                ->where('model', 'Course')
                ->where('model_id', $courseId)
                ->with('user')
                ->selectRaw('user_id, COUNT(*) as count')
                ->groupBy('user_id')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * Get activity trends
     */
    public function getActivityTrends(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'daily_trends' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
            'hourly_trends' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('HOUR(created_at) as hour, COUNT(*) as count')
                ->groupBy('hour')
                ->orderBy('hour')
                ->get(),
            'action_trends' => ActivityLog::where('created_at', '>=', $startDate)
                ->selectRaw('action, DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('action', 'date')
                ->orderBy('date')
                ->get()
                ->groupBy('action'),
        ];
    }
}