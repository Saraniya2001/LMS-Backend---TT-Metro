<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request)
    {
        $this->authorize('viewAny', Enrollment::class);
        
        $query = Enrollment::with(['user','course']);
        if ($request->query('course_id')) {
            $query->where('course_id', $request->query('course_id'));
        }
        if ($request->query('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }
        if ($request->query('status')) {
            $query->where('status', $request->query('status'));
        }
        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Enrollment::class);
        
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'status' => ['nullable', Rule::in(['enrolled','completed','dropped','failed'])],
            'enrolled_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date', 'after_or_equal:enrolled_at'],
            'final_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $validated['user_id'], 'course_id' => $validated['course_id']],
            $validated
        );
        return response()->json($enrollment->load(['user','course']), Response::HTTP_CREATED);
    }

    public function destroy(Enrollment $enrollment)
    {
        $this->authorize('delete', $enrollment);
        
        $enrollment->delete();
        return response()->noContent();
    }
}
