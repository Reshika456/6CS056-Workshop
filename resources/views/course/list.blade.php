@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}">Create Course</a>
    <br><br>

    <div class="form-group">
        <label for="course-search">Search Courses</label>
        <input type="search" id="course-search" placeholder="Search by course name...">
    </div>

    <p id="search-status" style="color: red;"></p>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Owner</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>{{ $course->user->name }} (ID {{ $course->user_id }})</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <form action="{{ route('courses.destroy', $course) }}" method="POST" style="display:inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const searchStatus = document.querySelector('#search-status');
        const csrfToken = '{{ csrf_token() }}';

        let searchTimeout;           // for debouncing
        let courseController = null; // for aborting old requests

        // Stop course names from being read as HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        async function searchCourses(search) {
            // Cancel the previous request if it is still running
            if (courseController) {
                courseController.abort();
            }
            courseController = new AbortController();

            const params = new URLSearchParams({ search: search });
            console.log('Sending request for:', search);

            try {
                searchStatus.textContent = '';

                const response = await fetch(`/courses/search?${params}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: courseController.signal
                });

                // Server error (500, 403, etc.)
                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }

                const courses = await response.json();

                if (courses.length === 0) {
                    courseResults.innerHTML = `
                        <tr>
                            <td colspan="8">No courses found.</td>
                        </tr>
                    `;
                    return;
                }

                courseResults.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                // A cancelled request is not a real error
                if (error.name === 'AbortError') {
                    console.log('Previous request aborted');
                    return;
                }

                console.error(error);
                searchStatus.textContent = 'Could not load courses. Please try again.';
            }
        }

        // Debounce: wait 400 ms after the user stops typing
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            const value = this.value;
            searchTimeout = setTimeout(function () {
                searchCourses(value);
            }, 400);
        });

        function buildTableRow(course) {
            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${escapeHtml(course.name)}</td>
                    <td>${course.duration} weeks</td>
                                        <td>${Number(course.fee).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>${escapeHtml(course.user.name)} (ID ${course.user_id})</td>
                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>
                        <form action="/courses/${course.id}" method="POST" style="display:inline">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>
@endsection