<?php

namespace App\Http\Controllers;

use App\Models\Result;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\ClassRoom;
use App\Models\Section;
use App\Models\Shift;
use App\Models\StudentEnrollment;
use App\Models\StudentSession;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    public function index(Request $request)
    {
        $query = Result::with([
            'enrollment.student',
            'examSubject.exam',
            'examSubject.subject'
        ]);

        if ($request->filled('exam_id')) {
            $query->whereHas('examSubject', function ($q) use ($request) {
                $q->where('exam_id', $request->exam_id);
            });
        }

        $results = $query->latest()->paginate(20)->withQueryString();
        $exams = Exam::orderBy('name')->get();

        return view('results.index', compact('results', 'exams'));
    }

    public function create(Request $request)
    {
        $filters = array_merge([
            'class_id' => null,
            'section_id' => null,
            'student_session_id' => null,
            'exam_id' => null,
            'subject_id' => null,
            'shift_id' => null,
        ], $request->validate([
                        'class_id' => 'nullable|exists:classes,id',
                        'section_id' => 'nullable|exists:sections,id',
                        'student_session_id' => 'nullable|exists:student_sessions,id',
                        'exam_id' => 'nullable|exists:exams,id',
                        'subject_id' => 'nullable|exists:subjects,id',
                        'shift_id' => 'nullable|exists:shifts,id',
                    ]));

        $classes = ClassRoom::orderBy('name')->get();
        $sections = Section::orderBy('name')->get();
        $sessions = StudentSession::orderBy('name')->get();
        $shifts = Shift::orderBy('name')->get();
        $exams = Exam::orderBy('name')->get();

        $subjectsQuery = Subject::query();

        if ($filters['exam_id']) {
            $examSubjectsQuery = ExamSubject::select('subject_id')
                ->where('exam_id', $filters['exam_id']);

            if ($filters['class_id']) {
                $examSubjectsQuery->where('class_id', $filters['class_id']);
            }

            $subjectsQuery->whereIn('id', $examSubjectsQuery);

        } elseif ($filters['class_id']) {

            $subjectsQuery->whereIn(
                'id',
                ExamSubject::select('subject_id')
                    ->where('class_id', $filters['class_id'])
            );
        }

        $subjects = $subjectsQuery->orderBy('name')->get();

        $filterComplete = collect($filters)->every(
            fn($value) => filled($value)
        );

        $enrollments = collect();
        $examSubject = null;
        $markComponents = collect();
        $existingResults = collect();
        $selectionError = null;

        if ($filterComplete) {

            $exam = Exam::findOrFail($filters['exam_id']);


            $examSubject = ExamSubject::with('subject')
                ->where('exam_id', $filters['exam_id'])
                ->where('subject_id', $filters['subject_id'])
                ->where('class_id', $filters['class_id'])
                ->first();

            if (!$examSubject) {

                $selectionError =
                    'The selected subject is not configured for this exam and class.';

            } else {

                $markComponents = collect([
                    'written' => [
                        'label' => 'Written',
                        'maximum_column' => 'retained_marks',
                        'result_column' => 'written_marks'
                    ],
                    'mcq' => [
                        'label' => 'MCQ',
                        'maximum_column' => 'mcq_marks',
                        'result_column' => 'mcq_marks'
                    ],
                    'practical' => [
                        'label' => 'Practical',
                        'maximum_column' => 'practical_marks',
                        'result_column' => 'practical_marks'
                    ],
                ])->filter(function ($component, $type) use ($examSubject) {
                    return Subject::supportsMark(
                        $examSubject->subject->mark_type,
                        $type
                    );
                })->map(function ($component) use ($examSubject) {

                    $component['maximum'] = (float) (
                        $examSubject->{$component['maximum_column']} ?? 0
                    );

                    return $component;
                });

                if ($markComponents->isEmpty()) {

                    $selectionError =
                        'The selected subject has no supported mark type.';

                } else {

                    $enrollments = StudentEnrollment::with([
                        'student',
                        'classRoom'
                    ])
                        ->where('class_id', $filters['class_id'])
                        ->where('section_id', $filters['section_id'])
                        ->where('student_session_id', $filters['student_session_id'])
                        ->where('shift_id', $filters['shift_id'])
                        ->orderBy('roll_no')
                        ->get();

                    $existingResults = Result::whereIn(
                        'enrollment_id',
                        $enrollments->pluck('id')
                    )
                        ->where('exam_subject_id', $examSubject->id)
                        ->get()
                        ->keyBy('enrollment_id');
                }
            }

        }

        return view('results.create', compact(
            'filters',
            'classes',
            'sections',
            'sessions',
            'shifts',
            'exams',
            'subjects',
            'filterComplete',
            'enrollments',
            'examSubject',
            'markComponents',
            'existingResults',
            'selectionError'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'student_session_id' => 'required|exists:student_sessions,id',
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'shift_id' => 'required|exists:shifts,id',

            'selected_enrollments' => 'required|array|min:1',
            'selected_enrollments.*' =>
                'required|integer|distinct|exists:student_enrollments,id',

            'marks' => 'required|array',
            'marks.*' => 'nullable|array',
            'marks.*.written' => 'nullable|numeric|min:0',
            'marks.*.mcq' => 'nullable|numeric|min:0',
            'marks.*.practical' => 'nullable|numeric|min:0',
        ]);


        $enrollments = StudentEnrollment::whereIn(
            'id',
            $validated['selected_enrollments']
        )
            ->where('class_id', $validated['class_id'])
            ->where('section_id', $validated['section_id'])
            ->where('student_session_id', $validated['student_session_id'])
            ->where('shift_id', $validated['shift_id'])
            ->get();

        if (
            $enrollments->count() !==
            count($validated['selected_enrollments'])
        ) {
            return back()
                ->withErrors([
                    'selected_enrollments' =>
                        'One or more selected students do not match the chosen filters.'
                ])
                ->withInput();
        }

        $examSubject = ExamSubject::with('subject')
            ->where('exam_id', $validated['exam_id'])
            ->where('subject_id', $validated['subject_id'])
            ->where('class_id', $validated['class_id'])
            ->first();

        if (!$examSubject) {
            return back()
                ->withErrors([
                    'subject_id' =>
                        'The selected subject is not configured for this exam and class.'
                ])
                ->withInput();
        }

        $markComponents = collect([
            'written' => [
                'label' => 'Written',
                'maximum_column' => 'retained_marks',
                'result_column' => 'written_marks'
            ],
            'mcq' => [
                'label' => 'MCQ',
                'maximum_column' => 'mcq_marks',
                'result_column' => 'mcq_marks'
            ],
            'practical' => [
                'label' => 'Practical',
                'maximum_column' => 'practical_marks',
                'result_column' => 'practical_marks'
            ],
        ])->filter(function ($component, $type) use ($examSubject) {
            return Subject::supportsMark(
                $examSubject->subject->mark_type,
                $type
            );
        });

        if ($markComponents->isEmpty()) {
            return back()
                ->withErrors([
                    'subject_id' =>
                        'The selected subject has no supported mark type.'
                ])
                ->withInput();
        }

        $errors = [];
        $scores = [];

        foreach ($enrollments as $enrollment) {

            $totalMarks = 0.0;

            // All columns get a default value of zero.
            $componentMarks = [
                'written_marks' => 0,
                'mcq_marks' => 0,
                'practical_marks' => 0,
            ];

            $studentMarks = $validated['marks'][$enrollment->id] ?? [];

            foreach ($markComponents as $type => $component) {

                $mark = $studentMarks[$type] ?? null;

                $maximum = (float) (
                    $examSubject->{$component['maximum_column']} ?? 0
                );

                if ($mark === null || $mark === '') {

                    $errors["marks.{$enrollment->id}.{$type}"] =
                        "Enter {$component['label']} marks between 0 and {$maximum} for this student.";

                    continue;
                }

                if ((float) $mark > $maximum) {

                    $errors["marks.{$enrollment->id}.{$type}"] =
                        "{$component['label']} marks cannot exceed {$maximum}.";

                    continue;
                }

                $componentMarks[$component['result_column']] =
                    (float) $mark;

                $totalMarks += (float) $mark;
            }

            if ($totalMarks > (float) $examSubject->full_marks) {

                $errors["marks.{$enrollment->id}"] =
                    "The total marks cannot exceed {$examSubject->full_marks} for this student.";

            } else {

                $scores[$enrollment->id] = array_merge(
                    $componentMarks,
                    [
                        'obtained_marks' => $totalMarks,
                        'status' => $totalMarks >=
                            (float) $examSubject->pass_marks
                            ? 'pass'
                            : 'fail',
                    ]
                );
            }
        }

        if (!empty($errors)) {
            return back()
                ->withErrors($errors)
                ->withInput();
        }

        DB::transaction(function () use ($enrollments, $examSubject, $scores) {
            foreach ($enrollments as $enrollment) {

                Result::updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'exam_subject_id' => $examSubject->id,
                    ],
                    $scores[$enrollment->id]
                );
            }
        });

        return redirect()->route('results.index', [
            'class_id' => $validated['class_id'],
            'section_id' => $validated['section_id'],
            'student_session_id' => $validated['student_session_id'],
            'exam_id' => $validated['exam_id'],
            'subject_id' => $validated['subject_id'],
            'shift_id' => $validated['shift_id'],
        ])->with(
                'success',
                count($validated['selected_enrollments']) . ' result(s) saved successfully.'
            );
    }

    public function show(Result $result)
    {
        $result->load([
            'enrollment.student',
            'enrollment.classRoom',
            'enrollment.section',
            'enrollment.studentSession',
            'examSubject.exam.session',
            'examSubject.subject',
        ]);

        $examId = $result->examSubject->exam_id;

        $examResults = Result::with([
            'examSubject.subject'
        ])
            ->where('enrollment_id', $result->enrollment_id)
            ->whereHas('examSubject', function ($query) use ($examId) {
                $query->where('exam_id', $examId);
            })
            ->get();

        return view('results.show', compact(
            'result',
            'examResults'
        ));
    }

    public function edit(Result $result)
    {
        $enrollments = StudentEnrollment::with('student')->get();

        $examSubjects = ExamSubject::with([
            'exam',
            'subject',
            'classRoom'
        ])->get();

        return view('results.edit', compact(
            'result',
            'enrollments',
            'examSubjects'
        ));
    }

    public function update(Request $request, Result $result)
    {
        $validated = $request->validate([
            'enrollment_id' => 'required|exists:student_enrollments,id',
            'exam_subject_id' => 'required|exists:exam_subjects,id',
            'obtained_marks' => 'required|numeric|min:0',
            'status' => 'required|in:pass,fail,absent',
        ]);

        // Do not insert NULL into NOT NULL columns.
        $validated['written_marks'] = $result->written_marks ?? 0;
        $validated['mcq_marks'] = $result->mcq_marks ?? 0;
        $validated['practical_marks'] = $result->practical_marks ?? 0;

        $result->update($validated);

        return redirect()
            ->route('results.index')
            ->with('success', 'Result updated successfully!');
    }

    public function destroy(Result $result)
    {
        $result->delete();

        return redirect()
            ->route('results.index')
            ->with('success', 'Result deleted successfully!');
    }
}
