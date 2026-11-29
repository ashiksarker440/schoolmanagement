@extends('layouts.master')
@section('title', 'Add Exam ')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="page-heading">
            <div class="page-heading-copy">
                <span class="page-icon"><i class="bi bi-award"></i></span>
                <div>
                    <h1 class="h3 mb-1">Add Exam </h1>
                </div>
            </div>
        </div>

        <section class="panel mt-3">
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('results.create') }}" method="GET">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="class_id">Class <span class="text-danger">*</span></label>
                            <select id="class_id" name="class_id" class="form-control" required>
                                <option value="">-- Select Class --</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" @selected($filters['class_id'] == $class->id)>
                                        {{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="section_id">Section <span class="text-danger">*</span></label>
                            <select id="section_id" name="section_id" class="form-control" required>
                                <option value="">-- Select Section --</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}" @selected($filters['section_id'] == $section->id)>
                                        {{ $section->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="student_session_id">Session <span class="text-danger">*</span></label>
                            <select id="student_session_id" name="student_session_id" class="form-control" required>
                                <option value="">-- Select Session --</option>
                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}" @selected($filters['student_session_id'] == $session->id)>
                                        {{ $session->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="exam_id">Exams <span class="text-danger">*</span></label>
                            <select id="exam_id" name="exam_id" class="form-control" required>
                                <option value="">-- Select Exams --</option>
                                @forelse($exams as $exam)
                                    <option value="{{ $exam->id }}" @selected($filters['exam_id'] == $exam->id)>{{ $exam->name }}
                                    </option>
                                @empty
                                    <option value="" disabled>No exams available; create an exam first.</option>
                                @endforelse
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="subject_id">Subject <span class="text-danger">*</span></label>
                            <select id="subject_id" name="subject_id" class="form-control" required>
                                <option value="">-- Select Subject --</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected($filters['subject_id'] == $subject->id)>
                                        {{ $subject->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="shift_id">Shift <span class="text-danger">*</span></label>
                            <select id="shift_id" name="shift_id" class="form-control" required>
                                <option value="">-- Select Shift --</option>
                                @foreach($shifts as $shift)
                                    <option value="{{ $shift->id }}" @selected($filters['shift_id'] == $shift->id)>
                                        {{ $shift->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-info"><i class="bi bi-search"></i> Load Results</button>
                </form>
            </div>

            @if($selectionError)
                <div class="alert alert-warning mx-3">{{ $selectionError }}</div>
            @elseif($filterComplete)
                @if($enrollments->isEmpty())
                    <div class="alert alert-info mx-3">No students match the selected filters.</div>
                @else
                    <form action="{{ route('results.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $filters['class_id'] }}">
                        <input type="hidden" name="section_id" value="{{ $filters['section_id'] }}">
                        <input type="hidden" name="student_session_id" value="{{ $filters['student_session_id'] }}">
                        <input type="hidden" name="exam_id" value="{{ $filters['exam_id'] }}">
                        <input type="hidden" name="subject_id" value="{{ $filters['subject_id'] }}">
                        <input type="hidden" name="shift_id" value="{{ $filters['shift_id'] }}">

                        @error('selected_enrollments')
                            <div class="alert alert-danger mx-3">{{ $message }}</div>
                        @enderror

                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Select</th>
                                        <th>Roll</th>
                                        <th>Student</th>
                                        @foreach($markComponents as $component)
                                            <th>{{ $component['label'] }} <small class="text-muted">/
                                                    {{ $component['maximum'] }}</small></th>
                                        @endforeach
                                        <th>Total / Full Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($enrollments as $enrollment)
                                        @php
                                            $existingResult = $existingResults->get($enrollment->id);
                                        @endphp
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="selected_enrollments[]" value="{{ $enrollment->id }}"
                                                    aria-label="Select {{ $enrollment->student->name ?? 'student' }}"
                                                    @checked(in_array($enrollment->id, old('selected_enrollments', [])))>
                                            </td>
                                            <td>{{ $enrollment->roll_no ?? '-' }}</td>
                                            <td>
                                                <strong>{{ $enrollment->student->name ?? 'N/A' }}</strong>
                                                <br><small class="text-muted">{{ $enrollment->classRoom->name ?? '-' }}</small>
                                                @if($existingResult)
                                                    <br><small class="text-muted">Previously saved total:
                                                        {{ $existingResult->obtained_marks }}</small>
                                                @endif
                                            </td>
                                            @foreach($markComponents as $type => $component)
                                                @php
                                                    $resultColumn = $component['result_column'];
                                                    $fieldName = 'marks.' . $enrollment->id . '.' . $type;
                                                @endphp
                                                <td>
                                                    <input type="number" name="marks[{{ $enrollment->id }}][{{ $type }}]"
                                                        class="form-control @error($fieldName) is-invalid @enderror" min="0"
                                                        max="{{ $component['maximum'] }}" step="0.01"
                                                        value="{{ old($fieldName, $existingResult?->{$resultColumn}) }}"
                                                        aria-label="{{ $component['label'] }} marks for {{ $enrollment->student->name ?? 'student' }}">
                                                    @error($fieldName)
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </td>
                                            @endforeach
                                            <td>
                                                {{ $examSubject->full_marks }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer">
                            <button class="btn btn-primary"><i class="fas fa-save"></i> Save Selected Results</button>
                            <a href="{{ route('results.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                @endif
            @endif
        </section>
    </div>
@endsection