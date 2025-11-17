<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseContent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CourseContentController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $query = $course->courseContents();

        // Filter by type if provided
        if ($request->query('type')) {
            $query->where('type', $request->query('type'));
        }

        // Filter by published status
        if ($request->query('published') !== null) {
            $query->where('is_published', $request->boolean('published'));
        }

        // Order by order field, then by created_at
        $contents = $query->orderBy('order')->orderBy('created_at')->paginate(20);

        return response()->json($contents);
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['document', 'video', 'link', 'text', 'image'])],
            'file_path' => ['nullable', 'string', 'max:255'],
            'file_size' => ['nullable', 'integer', 'min:0'],
            'file_type' => ['nullable', 'string', 'max:50'],
            'content' => ['nullable', 'string'],
            'url' => ['nullable', 'url', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        // Auto-set published_at if is_published is true and published_at is null
        if (($validated['is_published'] ?? false) && !isset($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $content = $course->courseContents()->create($validated);

        return response()->json($content->load('course'), Response::HTTP_CREATED);
    }

    public function show(CourseContent $courseContent)
    {
        $this->authorize('view', $courseContent->course);

        return response()->json($courseContent->load('course'));
    }

    public function update(Request $request, CourseContent $courseContent)
    {
        $this->authorize('update', $courseContent->course);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['sometimes', Rule::in(['document', 'video', 'link', 'text', 'image'])],
            'file_path' => ['nullable', 'string', 'max:255'],
            'file_size' => ['nullable', 'integer', 'min:0'],
            'file_type' => ['nullable', 'string', 'max:50'],
            'content' => ['nullable', 'string'],
            'url' => ['nullable', 'url', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        // Auto-set published_at if is_published is true and published_at is null
        if (($validated['is_published'] ?? false) && !isset($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $courseContent->update($validated);

        return response()->json($courseContent->fresh()->load('course'));
    }

    public function destroy(CourseContent $courseContent)
    {
        $this->authorize('update', $courseContent->course);

        $courseContent->delete();

        return response()->noContent();
    }

    public function reorder(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $validated = $request->validate([
            'contents' => ['required', 'array'],
            'contents.*.id' => ['required', 'integer', 'exists:course_contents,id'],
            'contents.*.order' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($validated['contents'] as $item) {
            CourseContent::where('id', $item['id'])
                ->where('course_id', $course->id)
                ->update(['order' => $item['order']]);
        }

        return response()->json(['message' => 'Content order updated successfully']);
    }

    public function bulkPublish(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $validated = $request->validate([
            'content_ids' => ['required', 'array'],
            'content_ids.*' => ['integer', 'exists:course_contents,id'],
            'is_published' => ['required', 'boolean'],
        ]);

        $updateData = ['is_published' => $validated['is_published']];
        
        if ($validated['is_published']) {
            $updateData['published_at'] = now();
        }

        CourseContent::whereIn('id', $validated['content_ids'])
            ->where('course_id', $course->id)
            ->update($updateData);

        return response()->json([
            'message' => $validated['is_published'] ? 'Contents published successfully' : 'Contents unpublished successfully'
        ]);
    }
}