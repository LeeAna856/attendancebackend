<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $query = $section->allStudents();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('student_id', 'like', "%{$search}%");
            });
        }

        $students = $query->get()->map(function ($student) {
            return array_merge($student->toArray(), [
                'full_name' => $student->full_name,
                'attendance_summary' => $student->attendance_summary,
            ]);
        });

        return response()->json($students);
    }

    public function store(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $request->validate([
            'student_id' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        $student = $section->allStudents()->create($request->only('student_id', 'first_name', 'last_name', 'email'));

        return response()->json(array_merge($student->toArray(), [
            'full_name' => $student->full_name,
            'attendance_summary' => $student->attendance_summary,
        ]), 201);
    }

    public function update(Request $request, Section $section, Student $student)
    {
        $this->authorizeSection($request, $section);

        $request->validate([
            'student_id' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'is_dropped' => 'boolean',
        ]);

        $student->update($request->only('student_id', 'first_name', 'last_name', 'email', 'is_dropped'));

        return response()->json(array_merge($student->fresh()->toArray(), [
            'full_name' => $student->fresh()->full_name,
            'attendance_summary' => $student->fresh()->attendance_summary,
        ]));
    }

    public function destroy(Request $request, Section $section, Student $student)
    {
        $this->authorizeSection($request, $section);
        $student->delete();

        return response()->json(['message' => 'Student deleted']);
    }

    public function importExcel(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $imported = 0;
        $errors = [];

        if ($extension === 'csv') {
            $handle = fopen($file->getPathname(), 'r');
            $header = null;

            while (($row = fgetcsv($handle)) !== false) {
                if (! $header) {
                    $header = array_map('strtolower', array_map('trim', $row));

                    continue;
                }

                $data = array_combine($header, $row);
                $result = $this->importRow($section, $data, $imported + 1);

                if ($result['success']) {
                    $imported++;
                } else {
                    $errors[] = $result['error'];
                }
            }
            fclose($handle);
        } else {
            // For xlsx/xls, we read manually using a simple approach
            // Recommend using maatwebsite/excel in production
            return response()->json([
                'message' => 'For .xlsx files, please install maatwebsite/excel package. Use .csv for now.',
                'hint' => 'Run: composer require maatwebsite/excel',
            ], 422);
        }

        return response()->json([
            'message' => "{$imported} students imported successfully",
            'imported' => $imported,
            'errors' => $errors,
        ]);
    }

    private function importRow(Section $section, array $data, int $rowNum): array
    {
        // Support common column name variations
        $firstName = $data['first_name'] ?? $data['firstname'] ?? $data['first name'] ?? null;
        $lastName = $data['last_name'] ?? $data['lastname'] ?? $data['last name'] ?? null;
        $studentId = $data['student_id'] ?? $data['id'] ?? $data['student id'] ?? null;
        $email = $data['email'] ?? null;

        if (! $firstName || ! $lastName) {
            return ['success' => false, 'error' => "Row {$rowNum}: Missing first_name or last_name"];
        }

        $section->allStudents()->create([
            'first_name' => trim($firstName),
            'last_name' => trim($lastName),
            'student_id' => $studentId ? trim($studentId) : null,
            'email' => $email ? trim($email) : null,
        ]);

        return ['success' => true];
    }

    private function authorizeSection(Request $request, Section $section)
    {
        if ($section->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }
    }
}
