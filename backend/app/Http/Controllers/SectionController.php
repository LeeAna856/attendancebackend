<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function index(Request $request)
    {
        $sections = Section::where('user_id', $request->user()->id)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        return response()->json($sections);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'school_year' => 'nullable|string|max:50',
            'semester' => 'nullable|string|max:50',
        ]);

        $section = Section::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'subject' => $request->subject,
            'school_year' => $request->school_year,
            'semester' => $request->semester,
        ]);

        return response()->json($section, 201);
    }

    public function show(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $section->load('students');

        return response()->json($section);
    }

    public function update(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);

        $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'school_year' => 'nullable|string|max:50',
            'semester' => 'nullable|string|max:50',
        ]);

        $section->update($request->only('name', 'subject', 'school_year', 'semester'));

        return response()->json($section);
    }

    public function destroy(Request $request, Section $section)
    {
        $this->authorizeSection($request, $section);
        $section->delete();

        return response()->json(['message' => 'Section deleted']);
    }

    private function authorizeSection(Request $request, Section $section)
    {
        if ($section->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }
    }
}
