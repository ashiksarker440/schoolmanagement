
@extends('layouts.master')
@section('title', 'Exam Details')

@section('content')

<div class="container-fluid px-3 px-lg-4 py-4">

    {{-- Page Heading --}}
    <div class="page-heading">
        <div class="page-heading-copy">
            <span class="page-icon">
                <i class="bi bi-journal-text"></i>
            </span>

            <div>
                <h1 class="h3 mb-1">{{ $exam->name }}</h1>
                <p class="text-muted mb-0">Exam Details and Subject Information</p>
            </div>
        </div>

        <div class="heading-actions">
            <a href="{{ route('exams.index') }}"
               class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    {{-- Exam Information and Actions --}}
    <div class="row mt-3 g-3">

        <div class="col-md-6">
            <div class="panel h-100">

                <div class="panel-header">
                    <h2 class="h5 mb-0">Exam Information</h2>
                </div>

                <div class="card-body">

                    <dl class="row mb-0">

                        <dt class="col-sm-4">Exam Name</dt>
                        <dd class="col-sm-8">
                            <strong>{{ $exam->name }}</strong>
                        </dd>

                        <dt class="col-sm-4">Session</dt>
                        <dd class="col-sm-8">
                            {{ $exam->session?->name ?? '-' }}
                        </dd>

                        <dt class="col-sm-4">Start Date</dt>
                        <dd class="col-sm-8">
                            {{ $exam->start_date?->format('d M Y') ?? '-' }}
                        </dd>

                        <dt class="col-sm-4">End Date</dt>
                        <dd class="col-sm-8">
                            {{ $exam->end_date?->format('d M Y') ?? '-' }}
                        </dd>

                        <dt class="col-sm-4">Status</dt>
                        <dd class="col-sm-8">

                            @php
                                $statusColors = [
                                    'upcoming' => 'warning',
                                    'ongoing' => 'primary',
                                    'completed' => 'success',
                                ];

                                $statusColor = $statusColors[strtolower($exam->status ?? '')] ?? 'secondary';
                            @endphp

                            <span class="badge bg-{{ $statusColor }}">
                                {{ ucfirst($exam->status ?? 'Unknown') }}
                            </span>

                        </dd>

                    </dl>

                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="col-md-6">
            <div class="panel h-100">

                <div class="panel-header">
                    <h2 class="h5 mb-0">Actions</h2>
                </div>

                <div class="card-body">

                    <a href="{{ route('exams.edit', $exam) }}"
                       class="btn btn-warning w-100 mb-2">
                        <i class="fas fa-edit"></i> Edit Exam
                    </a>

                    <a href="{{ route('exam-subjects.create') }}?exam_id={{ $exam->id }}"
                       class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-plus-circle"></i> Add Subject
                    </a>

                    <form action="{{ route('exams.destroy', $exam) }}"
                          method="POST"
                          onsubmit="return confirm('Are you sure you want to delete this exam?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-danger w-100">
                            <i class="fas fa-trash"></i> Delete Exam
                        </button>

                    </form>

                </div>
            </div>
        </div>

    </div>

    {{-- Exam Subjects --}}
    @php
        $examSubjects = $exam->subjects ?? collect();
    @endphp

    <section class="panel mt-3">

        <div class="panel-header d-flex justify-content-between align-items-center">

            <h2 class="h5 mb-0">
                Exam Subjects
                <span class="badge bg-primary">
                    {{ $examSubjects->count() }}
                </span>
            </h2>

            <a href="{{ route('exam-subjects.create') }}?exam_id={{ $exam->id }}"
               class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg"></i> Add Subject
            </a>

        </div>

        <div class="table-responsive">

            <table class="table align-middle mb-0">

                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Written</th>
                        <th>MCQ</th>
                        <th>Practical</th>
                        <th>Full Marks</th>
                        <th>Pass Marks</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($examSubjects as $sub)

                        <tr>

                            <td>
                                {{ $sub->classRoom?->name ?? '-' }}
                            </td>

                            <td>
                                <strong>
                                    {{ $sub->subject?->name ?? '-' }}
                                </strong>
                            </td>

                            <td>{{ $sub->retained_marks ?? 0 }}</td>

                            <td>{{ $sub->mcq_marks ?? 0 }}</td>

                            <td>{{ $sub->practical_marks ?? '-' }}</td>

                            <td>
                                <strong>{{ $sub->full_marks ?? 0 }}</strong>
                            </td>

                            <td>{{ $sub->pass_marks ?? 0 }}</td>

                            <td>
                                <a href="{{ route('exam-subjects.show', $sub) }}"
                                   class="btn btn-sm btn-info"
                                   title="View Subject">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                No subjects added to this exam yet.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

</div>

@endsection
