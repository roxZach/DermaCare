@extends('layouts.app')
@section('title', 'My dashboard')
@php
    $next = $upcoming->first(fn ($a) => $a->starts_at->isFuture()) ?? $upcoming->first();
    $hour = now()->hour;
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $first = explode(' ', trim($patient->name))[0];
@endphp
@section('content')
<div class="welcome-card mb-4" data-reveal>
    <div class="row g-4 align-items-center position-relative" style="z-index:1">
        <div class="col-lg-6">
            <div class="small fw-semibold mb-1" style="opacity:.85"><i class="bi bi-person-vcard"></i> Patient ID {{ $patient->code }}</div>
            <h1 class="h2 mb-2">{{ $greet }}, {{ $first }} 👋</h1>
            <p class="sub mb-3">Here's your skin-health overview. How can we help today?</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('find-doctor') }}" class="btn btn-white"><i class="bi bi-stars"></i> Find the right doctor</a>
                <a href="{{ route('patient.appointments.create') }}" class="btn btn-glass"><i class="bi bi-calendar-plus"></i> Book appointment</a>
            </div>
        </div>
        <div class="col-lg-6">
            @if($next)
                <div class="next-appt">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                        <div>
                            <div class="small text-uppercase fw-bold" style="opacity:.8;letter-spacing:.06em">Next appointment</div>
                            <div class="fs-5 fw-bold">{{ $next->doctor->name }}</div>
                            <div class="small" style="opacity:.9"><i class="bi bi-calendar3"></i> {{ $next->date->format('l, j M') }} · <i class="bi bi-clock"></i> {{ \Carbon\Carbon::parse($next->time)->format('g:i A') }}</div>
                            @if($next->reason)<div class="small mt-1" style="opacity:.8">{{ \Illuminate\Support\Str::limit($next->reason, 60) }}</div>@endif
                        </div>
                        <div class="countdown" data-countdown="{{ $next->starts_at->format('Y-m-d\TH:i:s') }}"></div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        @if($next->isUpcoming())<a href="{{ route('patient.appointments.edit', $next) }}" class="btn btn-glass btn-sm"><i class="bi bi-arrow-repeat"></i> Reschedule</a>@endif
                        <a href="{{ route('patient.appointments.index') }}" class="btn btn-glass btn-sm">All appointments</a>
                    </div>
                </div>
            @else
                <div class="next-appt text-center py-4">
                    <i class="bi bi-calendar2-heart fs-1"></i>
                    <div class="fw-bold mt-2">No upcoming appointments</div>
                    <div class="small" style="opacity:.85">Book a visit, we'll show you the earliest free times.</div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach([
        [route('patient.appointments.create'), 'bi-calendar-plus', 'Book appointment', 'Live calendar, instant confirmation', ''],
        [route('patient.tele.create'), 'bi-camera-video', 'Ask online', 'Send photos to a dermatologist', 'indigo'],
        [route('patient.lesions'), 'bi-person-bounding-box', 'My lesions', 'Body map & tracking', 'sky'],
        [route('patient.bills.index'), 'bi-credit-card', 'Bills', $unpaid->count() ? $unpaid->count() . ' unpaid' : 'All paid up', $unpaid->count() ? 'coral' : 'amber'],
    ] as [$href, $icon, $title, $sub, $color])
        <div class="col-6 col-lg-3"><a href="{{ $href }}" class="card action-tile">
            <span class="icon-tile {{ $color }}"><i class="bi {{ $icon }}"></i></span>
            <span><span class="t d-block">{{ $title }}</span><span class="s">{{ $sub }}</span></span>
        </a></div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar2-week text-primary me-1"></i> Upcoming appointments</span>
        <a href="{{ route('patient.appointments.index') }}" class="small fw-semibold text-decoration-none">View all</a></div>
        <ul class="list-group list-group-flush">
        @forelse($upcoming as $a)
            <li class="list-group-item d-flex gap-3 align-items-center">
                <div class="text-center rounded-3 px-2 py-1 flex-none" style="background:var(--dc-primary-50);min-width:56px">
                    <div class="small fw-bold text-uppercase" style="color:var(--dc-primary)">{{ $a->date->format('M') }}</div>
                    <div class="fs-5 fw-bold text-body-emphasis lh-1">{{ $a->date->format('j') }}</div></div>
                <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-body-emphasis">{{ $a->doctor->name }}</div>
                    <div class="small text-muted text-truncate">{{ $a->reason ?: $a->doctor->specialty }}</div></div>
                <span class="chip chip-soft">{{ \Carbon\Carbon::parse($a->time)->format('g:i A') }}</span>
            </li>
        @empty <li class="list-group-item"><div class="empty-state small"><i class="bi bi-calendar2"></i>No upcoming appointments.</div></li> @endforelse
    </ul></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-file-earmark-medical text-primary me-1"></i> Latest verified reports</span>
        <a href="{{ route('patient.reports') }}" class="small fw-semibold text-decoration-none">View all</a></div>
        <ul class="list-group list-group-flush">
        @forelse($reports as $r)
            <li class="list-group-item d-flex gap-3 align-items-center">
                <span class="icon-tile indigo flex-none" style="width:42px;height:42px;font-size:1.05rem"><i class="bi bi-clipboard2-check"></i></span>
                <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-body-emphasis">{{ $r->image->lesion->label }}</div>
                    <div class="small text-muted text-truncate">{{ $r->final_diagnosis }}</div></div>
                <a href="{{ route('print.report', $r) }}" class="btn btn-sm btn-outline-primary" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Report</a>
            </li>
        @empty <li class="list-group-item"><div class="empty-state small"><i class="bi bi-file-earmark"></i>No reports yet.</div></li> @endforelse
    </ul></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-camera-video text-primary me-1"></i> Teledermatology requests</span>
        <a href="{{ route('patient.tele.create') }}" class="small fw-semibold text-decoration-none">New request</a></div>
        <ul class="list-group list-group-flush">
        @forelse($tele as $t)
            <a href="{{ route('patient.tele.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span class="fw-semibold">{{ $t->subject }}</span>@include('partials.status', ['s' => $t->status])</a>
        @empty <li class="list-group-item"><div class="empty-state small"><i class="bi bi-camera"></i>No requests yet.</div></li> @endforelse
    </ul></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body d-flex flex-column justify-content-center gap-3">
        <div class="d-flex gap-3 align-items-center"><span class="ai-sparkle flex-none"><i class="bi bi-stars"></i></span>
            <div><div class="fw-bold text-body-emphasis">Noticed something new on your skin?</div>
                <div class="small text-muted">Describe it and we'll match you with the right specialist and the earliest free time.</div></div></div>
        <form action="{{ route('find-doctor') }}" method="GET" class="d-flex gap-2">
            <input name="q" class="form-control" placeholder="e.g. a new dark spot on my arm" required>
            <button class="btn btn-gradient text-nowrap"><i class="bi bi-search"></i> Match</button>
        </form>
    </div></div></div>
</div>
@endsection
