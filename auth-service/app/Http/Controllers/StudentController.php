<?php

namespace App\Http\Controllers;

use App\Models\User;

class StudentController extends Controller
{
    // List all students with their placement, company and supervisor (coordinator only)
    public function index()
    {
        $role = auth()->user()->role;

        // A supervisor's "My Students" page is the placements list, which shows only their own students
        if ($role === 'supervisor') {
            return redirect('/placements');
        }

        // Students may not see the list of all students
        abort_unless($role === 'coordinator', 403);

        $students = User::where('role', 'student')
            ->with(['placement.company', 'placement.supervisor'])
            ->orderBy('name')
            ->get();

        return view('students.index', ['students' => $students]);
    }
}