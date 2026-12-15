<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    // Workshop 5: only return the page, no student query here
    public function index()
    {
        return view('student.list');
    }

    // Workshop 5: search + pagination, returns JSON
    public function data(Request $request)
    {
        // 1. Get the search term
        $search = trim($request->query('search', ''));
        
        // 2. Get the requested page (minimum 1)
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 5;

        // 3. Create a Student query
        $query = Student::query();

        // 4. Apply the search if a search term exists
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        // Work out the last page from the total number of records
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        // 5. Pagination using skip() and take()
        $students = $query->orderBy('id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get(['id', 'name', 'email', 'phone']);

        // 6. Return students and pagination info as JSON
        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $total,
        ]);
    }

    public function create()
    {
        return view('student.create');
    }

    public function store(StoreStudentRequest $request)
    {
        $student = Student::create($request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    public function show(Student $student)
    {
        return view('student.detail', ['student' => $student]);
    }

    public function edit(Student $student)
    {
        return view('student.edit', ['student' => $student]);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $student->update($request->validated());

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }
}