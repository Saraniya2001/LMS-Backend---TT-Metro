<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Services\NotificationService;
use App\Events\AssignmentUpdated;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    use AuthorizesRequests;

    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }
    public function index(Request $request)
    {
        $this->authorize('viewAny', Assignment::class);
        
        $query = Assignment::with('course');
        if ($request->query('course_id')) {
            $query->where('course_id', $request->query('course_id'));
        }
        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Assignment::class);
        
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'due_date' => ['required', 'date'],
            'total_points' => ['nullable', 'integer', 'min:0'],
            'allow_late' => ['nullable', 'boolean'],
            'late_penalty' => ['nullable', 'integer', 'min:0'],
            'submission_type' => ['nullable', Rule::in(['file','text','both'])],
            'max_file_size' => ['nullable', 'integer', 'min:1'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $assignment = Assignment::create($validated);
        
        // Send notification to course users
        $this->notificationService->notifyAssignmentCreated($assignment);
        
        // Dispatch real-time event
        event(new AssignmentUpdated($assignment, 'created'));
        
        return response()->json($assignment->load('course'), Response::HTTP_CREATED);
    }

    public function show(Assignment $assignment)
    {
        $this->authorize('view', $assignment);
        
        return response()->json($assignment->load(['course','submissions']));
    }

    public function update(Request $request, Assignment $assignment)
    {
        $this->authorize('update', $assignment);
        
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'due_date' => ['sometimes', 'date'],
            'total_points' => ['nullable', 'integer', 'min:0'],
            'allow_late' => ['nullable', 'boolean'],
            'late_penalty' => ['nullable', 'integer', 'min:0'],
            'submission_type' => ['nullable', Rule::in(['file','text','both'])],
            'max_file_size' => ['nullable', 'integer', 'min:1'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $assignment->update($validated);
        
        // Dispatch real-time event for assignment updates
        event(new AssignmentUpdated($assignment, 'updated'));
        
        return response()->json($assignment->load('course'));
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorize('delete', $assignment);
        
        $assignment->delete();
        return response()->noContent();
    }
}
