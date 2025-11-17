<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\CourseContentController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnalyticsController;

// Public authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword']);
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Password management
    Route::put('/auth/change-password', [PasswordResetController::class, 'changePassword']);

    // User profile routes
    Route::prefix('user')->group(function () {
        Route::get('/profile', [UserProfileController::class, 'getProfile']);
        Route::put('/profile', [UserProfileController::class, 'updateProfile']);
        Route::post('/avatar', [UserProfileController::class, 'uploadAvatar']);
        Route::delete('/avatar', [UserProfileController::class, 'deleteAvatar']);
        Route::get('/courses', [UserProfileController::class, 'getUserCourses']);
        Route::get('/progress', [UserProfileController::class, 'getUserProgress']);
    });

    // Legacy user endpoint (keeping for compatibility)
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Resource routes
    Route::apiResource('courses', CourseController::class);
    Route::apiResource('assignments', AssignmentController::class);
    Route::apiResource('enrollments', EnrollmentController::class)->only(['index','store','destroy']);

    // Course content management
    Route::prefix('courses/{course}')->group(function () {
        Route::get('/contents', [CourseContentController::class, 'index']);
        Route::post('/contents', [CourseContentController::class, 'store']);
        Route::put('/contents/reorder', [CourseContentController::class, 'reorder']);
        Route::post('/contents/bulk-publish', [CourseContentController::class, 'bulkPublish']);
        
        Route::get('/announcements', [AnnouncementController::class, 'index']);
        Route::post('/announcements', [AnnouncementController::class, 'store']);
        Route::get('/announcements/recent', [AnnouncementController::class, 'getRecent']);
        Route::get('/announcements/pinned', [AnnouncementController::class, 'getPinned']);
        
        Route::get('/analytics', [CourseController::class, 'analytics']);
        Route::get('/enrollments/stats', [CourseController::class, 'enrollmentStats']);
    });

    // Course content CRUD
    Route::apiResource('course-contents', CourseContentController::class)->only(['show','update','destroy']);
    
    // Announcement CRUD
    Route::apiResource('announcements', AnnouncementController::class)->only(['show','update','destroy']);
    Route::put('/announcements/{announcement}/toggle-pin', [AnnouncementController::class, 'togglePin']);

    // Assignment submission management
    Route::prefix('assignments/{assignment}')->group(function () {
        Route::get('/submissions', [SubmissionController::class, 'index']);
        Route::post('/submissions', [SubmissionController::class, 'store']);
        Route::get('/grades', [SubmissionController::class, 'exportGrades']);
        Route::post('/grades/bulk', [SubmissionController::class, 'bulkGrade']);
    });

    // Submission CRUD
    Route::apiResource('submissions', SubmissionController::class)->only(['show','update','destroy']);
    Route::put('/submissions/{submission}/grade', [SubmissionController::class, 'grade']);

    // File upload and management
    Route::prefix('upload')->group(function () {
        Route::post('/submission', [FileUploadController::class, 'uploadSubmission']);
        Route::post('/avatar', [FileUploadController::class, 'uploadAvatar']);
        Route::post('/course-content', [FileUploadController::class, 'uploadCourseContent']);
    });

    Route::prefix('files')->group(function () {
        Route::get('/{fileId}/download', [FileUploadController::class, 'download']);
        Route::delete('/', [FileUploadController::class, 'deleteFile']);
        Route::get('/info', [FileUploadController::class, 'getFileInfo']);
    });

    // Notification system
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::get('/recent', [NotificationController::class, 'getRecent']);
        Route::get('/type/{type}', [NotificationController::class, 'getByType']);
        Route::post('/', [NotificationController::class, 'store']);
        Route::get('/{notification}', [NotificationController::class, 'show']);
        Route::put('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::delete('/{notification}', [NotificationController::class, 'destroy']);
    });

    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/cleanup', [NotificationController::class, 'cleanup']);

    // Activity logs
    Route::prefix('activity-logs')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index']);
        Route::get('/recent', [ActivityLogController::class, 'getRecentActivity']);
        Route::get('/stats', [ActivityLogController::class, 'getActivityStats']);
        Route::get('/trends', [ActivityLogController::class, 'getActivityTrends']);
        Route::get('/system', [ActivityLogController::class, 'getSystemActivity']);
        Route::get('/user/{user}', [ActivityLogController::class, 'getUserActivity']);
        Route::get('/course/{courseId}', [ActivityLogController::class, 'getCourseActivity']);
        Route::get('/{activityLog}', [ActivityLogController::class, 'show']);
        Route::delete('/cleanup', [ActivityLogController::class, 'cleanup']);
    });

    // Analytics
    Route::prefix('analytics')->group(function () {
        Route::get('/dashboard', [AnalyticsController::class, 'getDashboardStats']);
        Route::get('/user/{user}', [AnalyticsController::class, 'getUserAnalytics']);
        Route::get('/system', [AnalyticsController::class, 'getSystemAnalytics']);
    });
});
