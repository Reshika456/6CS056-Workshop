<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Admin sees every course, a normal user sees only their own
        $courses = $request->user()->role === 'admin'
            ? Course::with('user')->latest()->get()
            : $request->user()->courses()->with('user')->latest()->get();

        return view('course.list', ['courses' => $courses]);
    }

    // Workshop 5: search courses by name and return JSON
    public function search(Request $request)
    {
        // 1. Get the search term from the URL (?search=...)
        $search = trim($request->query('search', ''));

        // 2. Admin searches all courses, a normal user only their own
        $query = $request->user()->role === 'admin'
            ? Course::query()
            : $request->user()->courses();

        // 3. Keep only courses whose name contains the search term
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        // 4. Return the matching courses as JSON
        $courses = $query->with('user')->latest()->get();

        return response()->json($courses);
    }

    public function create()
    {
        return view('course.create');
    }

    public function store(StoreCourseRequest $request)
    {
        // Owner comes from the logged-in user, never from the form
        $course = $request->user()->courses()->create($request->validated());

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    public function show(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.detail', ['course' => $course]);
    }

    public function edit(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.edit', ['course' => $course]);
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->update($request->validated());

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    public function destroy(Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }
}