@extends('layouts.app')
@section('title', $doctor->name)
@php
    $isPatient = auth()->user()?->hasRole('patient');
    $bookUrl = $isPatient ? route('patient.appointments.create', ['doctor' => $doctor->id]) : null;
@endphp
@section('content')
<a href="{{ route('doctors') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> All dermatologists</a>

<div class="card doc-card mt-2 mb-4">
    <div class="cover" style="height:120px"></div>
    <div class="card-body pt-0">
        <div class="d-flex flex-wrap gap-4 align-items-end">
            <span class="dc-avatar xl v{{ ($doctor->id % 4) + 1 }}" style="margin-top:-48px;border:5px solid var(--dc-surface);box-shadow:var(--dc-shadow)">{{ $doctor->initials }}</span>
            <div class="flex-grow-1 pb-1">
                <h1 class="h2 mb-0">{{ $doctor->name }}</h1>
                <div class="text-muted">{{ $doctor->specialty }} · {{ $doctor->qualifications }}</div>
            </div>
            <div class="pb-1">
                @if($isPatient)
                    <a class="btn btn-gradient btn-lg" href="{{ $bookUrl }}"><i class="bi bi-calendar-plus"></i> Book appointment</a>
                @elseif(! auth()->check())
                    <a class="btn btn-gradient btn-lg" href="{{ route('register') }}">Register to book</a>
                @endif
            </div>
        </div>
        <div class="row g-3 mt-2">
            <div class="col-6 col-md-3"><div class="cond-pill"><span class="icon-tile amber" style="width:40px;height:40px;font-size:1rem"><i class="bi bi-star-fill"></i></span>
                <div><div class="small text-muted">Rating</div><div class="fw-bold text-body-emphasis">{{ $doctor->average_rating ? $doctor->average_rating . ' / 5' : 'New' }}</div></div></div></div>
            <div class="col-6 col-md-3"><div class="cond-pill"><span class="icon-tile indigo" style="width:40px;height:40px;font-size:1rem"><i class="bi bi-chat-quote"></i></span>
                <div><div class="small text-muted">Reviews</div><div class="fw-bold text-body-emphasis">{{ $doctor->reviews->count() }}</div></div></div></div>
            <div class="col-6 col-md-3"><div class="cond-pill"><span class="icon-tile sky" style="width:40px;height:40px;font-size:1rem"><i class="bi bi-briefcase"></i></span>
                <div><div class="small text-muted">Experience</div><div class="fw-bold text-body-emphasis">{{ $doctor->experience_years }} years</div></div></div></div>
            <div class="col-6 col-md-3"><div class="cond-pill"><span class="icon-tile" style="width:40px;height:40px;font-size:1rem"><i class="bi bi-cash-coin"></i></span>
                <div><div class="small text-muted">Consultation fee</div><div class="fw-bold text-body-emphasis">{{ number_format($doctor->consultation_fee, 0) }}</div></div></div></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-header"><i class="bi bi-person-lines-fill text-primary me-1"></i> About</div><div class="card-body">
            <p class="mb-0">{{ $doctor->bio ?: 'No biography yet.' }}</p>
        </div></div>
        <div class="card mb-4"><div class="card-header"><i class="bi bi-calendar-week text-primary me-1"></i> Weekly schedule</div>
            <div class="card-body"><div class="row g-2">
                @foreach(\App\Models\DoctorSchedule::DAYS as $i => $day)
                    @php($rows = $doctor->schedules->where('day_of_week', $i))
                    <div class="col-6 col-md-4"><div class="p-2 rounded-3 border {{ $rows->count() ? '' : 'opacity-50' }} {{ today()->dayOfWeek === $i ? 'border-primary' : '' }}">
                        <div class="small fw-bold text-body-emphasis">{{ $day }} @if(today()->dayOfWeek === $i)<span class="badge text-bg-primary ms-1">Today</span>@endif</div>
                        <div class="small text-muted">
                            @forelse($rows as $s){{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }}<br>@empty Closed @endforelse
                        </div>
                    </div></div>
                @endforeach
            </div></div>
        </div>
        <div class="card"><div class="card-header"><i class="bi bi-chat-quote text-primary me-1"></i> Patient reviews</div><div class="card-body">
            @forelse($doctor->reviews->sortByDesc('created_at')->take(5) as $r)
                <div class="d-flex gap-3 {{ $loop->last ? '' : 'mb-3 pb-3 border-bottom' }}">
                    <span class="dc-avatar v{{ ($r->id % 4) + 1 }}" style="width:34px;height:34px;font-size:.75rem"><i class="bi bi-person"></i></span>
                    <div><span class="rating small">{!! str_repeat('<i class="bi bi-star-fill"></i>', $r->rating) !!}</span>
                        <span class="small text-muted ms-1">{{ $r->created_at->format('d M Y') }}</span>
                        <div class="small">{{ $r->comment ?: 'No comment.' }}</div></div>
                </div>
            @empty <div class="empty-state small"><i class="bi bi-chat"></i>No reviews yet.</div> @endforelse
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card summary-card"><div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history text-primary me-1"></i> Availability</span><span class="small text-muted fw-normal">next 14 days</span></div>
            <div class="card-body" data-availability data-calendar-url="{{ route('doctors.calendar', $doctor) }}"
                 data-slots-url="{{ route('doctors.slots', $doctor) }}" @if($bookUrl) data-book-url="{{ $bookUrl }}" @endif>
                <div class="date-strip"><div class="d-flex gap-2">@for($i = 0; $i < 5; $i++)<div class="skeleton" style="width:74px;height:78px;border-radius:16px"></div>@endfor</div></div>
                <div class="avail-slots"></div>
                <div class="small text-muted mt-3">
                    @if($isPatient) <i class="bi bi-hand-index"></i> Tap a time to book it.
                    @elseif(! auth()->check()) <i class="bi bi-person-plus"></i> <a href="{{ route('register') }}">Create an account</a> or <a href="{{ route('login') }}">log in</a> to book.
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
