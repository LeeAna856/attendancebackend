<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Section;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /**
     * Get attendance for a section on a specific date
     */
    public function getByDate(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $request->validate(['date' => 'required|date']);

        $students = $section->students()->get();

        $records = AttendanceRecord::where('section_id', $section->id)
            ->whereDate('date', $request->date)
            ->get()
            ->keyBy('student_id');

        $attendance = $students->map(function ($student) use ($records, $request) {
            $record = $records->get($student->id);

            return [
                'student_id' => $student->id,
                'student' => [
                    'id' => $student->id,
                    'full_name' => $student->full_name,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'student_id' => $student->student_id,
                ],
                'date' => $request->date,
                'status' => $record ? $record->status : null,
                'record_id' => $record ? $record->id : null,
                'remarks' => $record ? $record->remarks : null,
            ];
        });

        return response()->json($attendance);
    }

    /**
     * Save/update attendance for a section on a date (bulk)
     */
    public function saveBulk(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $request->validate([
            'date' => 'required|date',
            'records' => 'required|array',
            'records.*.student_id' => 'required|exists:students,id',
            'records.*.status' => 'required|in:present,absent,late',
            'records.*.remarks' => 'nullable|string',
        ]);

        $saved = [];

        foreach ($request->records as $rec) {
            $record = AttendanceRecord::updateOrCreate(
                [
                    'student_id' => $rec['student_id'],
                    'date' => $request->date,
                ],
                [
                    'section_id' => $section->id,
                    'status' => $rec['status'],
                    'remarks' => $rec['remarks'] ?? null,
                ]
            );
            $saved[] = $record;
        }

        return response()->json(['message' => 'Attendance saved', 'count' => count($saved)]);
    }

    /**
     * Get summary (total present/absent/late) per student for a section
     */
    public function summary(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $students = $section->students()->with('attendanceRecords')->get();

        $summary = $students->map(function ($student) {
            $records = $student->attendanceRecords;

            return [
                'student_id' => $student->id,
                'full_name' => $student->full_name,
                'student_no' => $student->student_id,
                'present' => $records->where('status', 'present')->count(),
                'absent' => $records->where('status', 'absent')->count(),
                'late' => $records->where('status', 'late')->count(),
                'total_days' => $records->count(),
            ];
        });

        return response()->json($summary);
    }

    /**
     * Get all dates that have attendance records for a section
     */
    public function dates(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $dates = AttendanceRecord::where('section_id', $section->id)
            ->distinct()
            ->orderBy('date', 'desc')
            ->pluck('date');

        return response()->json($dates);
    }

    /**
     * Export attendance data (returns JSON, frontend handles Excel generation)
     */
    public function export(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $students = $section->students()->get();

        $dates = AttendanceRecord::where('section_id', $section->id)
            ->distinct()
            ->orderBy('date')
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
            ->toArray();

        $allRecords = AttendanceRecord::where('section_id', $section->id)
            ->get()
            ->groupBy('student_id');

        $rows = $students->map(function ($student) use ($dates, $allRecords) {
            $studentRecords = $allRecords->get($student->id, collect())->keyBy(fn ($r) => Carbon::parse($r->date)->format('Y-m-d'));

            $row = [
                'student_no' => $student->student_id ?? '',
                'last_name' => $student->last_name,
                'first_name' => $student->first_name,
            ];

            foreach ($dates as $date) {
                $record = $studentRecords->get($date);
                $row[$date] = $record ? strtoupper(substr($record->status, 0, 1)) : '';
            }

            $records = $allRecords->get($student->id, collect());
            $row['total_present'] = $records->where('status', 'present')->count();
            $row['total_late'] = $records->where('status', 'late')->count();
            $row['total_absent'] = $records->where('status', 'absent')->count();

            return $row;
        });

        return response()->json([
            'section' => $section,
            'dates' => $dates,
            'rows' => $rows,
        ]);
    }

    private function authorizeSection(Request $request, Section $section)
    {
        if ($section->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }
    }
}
