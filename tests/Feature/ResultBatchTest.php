<?php

namespace Tests\Feature;

use App\Http\Controllers\ResultController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResultBatchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('student_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('session_id')->nullable();
        });
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('mark_type')->default(1);
        });
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('student_session_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('shift_id');
            $table->string('roll_no')->nullable();
        });
        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->decimal('retained_marks', 5, 2)->default(0);
            $table->decimal('mcq_marks', 5, 2)->default(0);
            $table->decimal('practical_marks', 5, 2)->nullable();
            $table->decimal('full_marks', 5, 2);
            $table->decimal('pass_marks', 5, 2);
        });
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('exam_subject_id');
            $table->decimal('obtained_marks', 5, 2);
            $table->decimal('written_marks', 5, 2)->nullable();
            $table->decimal('mcq_marks', 5, 2)->nullable();
            $table->decimal('practical_marks', 5, 2)->nullable();
            $table->string('status');
            $table->timestamps();
            $table->unique(['enrollment_id', 'exam_subject_id']);
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'results',
            'exam_subjects',
            'student_enrollments',
            'students',
            'classes',
            'subjects',
            'exams',
            'shifts',
            'student_sessions',
            'sections',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_store_saves_only_selected_students_and_updates_existing_results(): void
    {
        $sectionId = DB::table('sections')->insertGetId(['name' => 'A']);
        $sessionId = DB::table('student_sessions')->insertGetId(['name' => '2026']);
        $otherSessionId = DB::table('student_sessions')->insertGetId(['name' => '2025']);
        $shiftId = DB::table('shifts')->insertGetId(['name' => 'Morning']);
        $examId = DB::table('exams')->insertGetId([
            'name' => 'Midterm',
            'session_id' => $sessionId,
        ]);
        DB::table('exams')->insert([
            'name' => 'Other Session Exam',
            'session_id' => $otherSessionId,
        ]);
        $subjectId = DB::table('subjects')->insertGetId(['name' => 'Math', 'mark_type' => 5]);
        $classId = DB::table('classes')->insertGetId(['name' => 'Class 1']);
        $examSubjectId = DB::table('exam_subjects')->insertGetId([
            'exam_id' => $examId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'retained_marks' => 40,
            'mcq_marks' => 30,
            'practical_marks' => 30,
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);

        $enrollmentIds = [];
        foreach (['Student One', 'Student Two', 'Student Three'] as $index => $name) {
            $studentId = DB::table('students')->insertGetId(['name' => $name]);
            $enrollmentIds[] = DB::table('student_enrollments')->insertGetId([
                'student_id' => $studentId,
                'student_session_id' => $sessionId,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'shift_id' => $shiftId,
                'roll_no' => (string) ($index + 1),
            ]);
        }

        $view = app(ResultController::class)->create(Request::create('/results/create', 'GET', [
            'section_id' => $sectionId,
            'student_session_id' => $sessionId,
            'class_id' => $classId,
            'exam_id' => $examId,
            'subject_id' => $subjectId,
            'shift_id' => $shiftId,
        ]));

        $this->assertSame('results.create', $view->name());
        $this->assertCount(3, $view->getData()['enrollments']);
        $this->assertCount(1, $view->getData()['classes']);
        $this->assertSame(['written', 'mcq', 'practical'], array_keys($view->getData()['markComponents']->all()));
        $this->assertCount(2, $view->getData()['exams']);

        DB::table('results')->insert([
            'enrollment_id' => $enrollmentIds[0],
            'exam_subject_id' => $examSubjectId,
            'obtained_marks' => 10,
            'status' => 'fail',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(ResultController::class)->store(Request::create('/results', 'POST', [
            'class_id' => $classId,
            'section_id' => $sectionId,
            'student_session_id' => $sessionId,
            'exam_id' => $examId,
            'subject_id' => $subjectId,
            'shift_id' => $shiftId,
            'selected_enrollments' => [$enrollmentIds[0], $enrollmentIds[1]],
            'marks' => [
                $enrollmentIds[0] => ['written' => '30', 'mcq' => '20', 'practical' => '10'],
                $enrollmentIds[1] => ['written' => '10', 'mcq' => '10', 'practical' => '5'],
                $enrollmentIds[2] => ['written' => '40', 'mcq' => '30', 'practical' => '29'],
            ],
        ]));

        $this->assertSame(2, DB::table('results')->count());
        $this->assertDatabaseHas('results', [
            'enrollment_id' => $enrollmentIds[0],
            'exam_subject_id' => $examSubjectId,
            'obtained_marks' => 60,
            'written_marks' => 30,
            'mcq_marks' => 20,
            'practical_marks' => 10,
            'status' => 'pass',
        ]);
        $this->assertDatabaseHas('results', [
            'enrollment_id' => $enrollmentIds[1],
            'exam_subject_id' => $examSubjectId,
            'obtained_marks' => 25,
            'written_marks' => 10,
            'mcq_marks' => 10,
            'practical_marks' => 5,
            'status' => 'fail',
        ]);
        $this->assertDatabaseMissing('results', ['enrollment_id' => $enrollmentIds[2]]);
    }
}
