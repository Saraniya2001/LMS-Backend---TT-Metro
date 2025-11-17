<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log for authenticated users
        if (!$request->user()) {
            return $response;
        }

        // Skip logging for certain routes
        if ($this->shouldSkipLogging($request)) {
            return $response;
        }

        try {
            $this->logRequest($request, $response);
        } catch (\Exception $e) {
            // Don't let logging errors break the request
            \Log::error('Activity logging failed: ' . $e->getMessage());
        }

        return $response;
    }

    /**
     * Determine if the request should skip logging
     */
    private function shouldSkipLogging(Request $request): bool
    {
        $skipRoutes = [
            'api/auth/refresh',
            'api/notifications',
            'api/activity-logs',
            'api/analytics',
        ];

        $currentRoute = $request->route()?->uri();

        foreach ($skipRoutes as $skipRoute) {
            if (str_starts_with($currentRoute, $skipRoute)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Log the request activity
     */
    private function logRequest(Request $request, Response $response): void
    {
        $user = $request->user();
        $method = $request->method();
        $route = $request->route();
        
        if (!$route) {
            return;
        }

        $action = $this->determineAction($method, $route);
        $model = $this->determineModel($route);
        $modelId = $this->extractModelId($request, $route);

        if ($action && $model && $modelId) {
            $this->activityLogService->logCrudActivity($action, $model, $modelId, $user, $request);
        }
    }

    /**
     * Determine the action based on HTTP method and route
     */
    private function determineAction(string $method, $route): ?string
    {
        $routeName = $route->getName();
        
        // Map HTTP methods to actions
        $methodActions = [
            'GET' => 'view',
            'POST' => 'create',
            'PUT' => 'update',
            'PATCH' => 'update',
            'DELETE' => 'delete',
        ];

        $action = $methodActions[$method] ?? null;

        // Override with specific route actions
        if ($routeName) {
            $routeActions = [
                'courses.store' => 'create',
                'courses.update' => 'update',
                'courses.destroy' => 'delete',
                'assignments.store' => 'create',
                'assignments.update' => 'update',
                'assignments.destroy' => 'delete',
                'submissions.store' => 'create',
                'submissions.update' => 'update',
                'submissions.destroy' => 'delete',
                'enrollments.store' => 'create',
                'enrollments.destroy' => 'delete',
            ];

            $action = $routeActions[$routeName] ?? $action;
        }

        return $action;
    }

    /**
     * Determine the model based on route
     */
    private function determineModel($route): ?string
    {
        $routeName = $route->getName();
        
        if (!$routeName) {
            return null;
        }

        $modelMap = [
            'courses' => 'Course',
            'assignments' => 'Assignment',
            'submissions' => 'Submission',
            'enrollments' => 'Enrollment',
            'course-contents' => 'CourseContent',
            'announcements' => 'Announcement',
            'notifications' => 'Notification',
        ];

        foreach ($modelMap as $routePrefix => $model) {
            if (str_starts_with($routeName, $routePrefix)) {
                return $model;
            }
        }

        return null;
    }

    /**
     * Extract model ID from request or route parameters
     */
    private function extractModelId(Request $request, $route): ?int
    {
        $parameters = $route->parameters();
        
        // Try to get ID from route parameters
        foreach (['course', 'assignment', 'submission', 'enrollment', 'course_content', 'announcement', 'notification'] as $param) {
            if (isset($parameters[$param])) {
                $model = $parameters[$param];
                if (is_object($model) && method_exists($model, 'getKey')) {
                    return $model->getKey();
                }
                if (is_numeric($model)) {
                    return (int) $model;
                }
            }
        }

        // Try to get ID from request data
        $idFields = ['course_id', 'assignment_id', 'submission_id', 'enrollment_id'];
        foreach ($idFields as $field) {
            if ($request->has($field)) {
                return (int) $request->input($field);
            }
        }

        return null;
    }
}