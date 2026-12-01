@extends('layouts.app')
@section('title', $appointment ? 'Reschedule appointment' : 'Book appointment')
@php
    $prefill = $prefill ?? [];
    $selDoctor = old('doctor_id', $selected);
    $selDate = old('date', $prefill['date'] ?? $appointment?->date->toDateString());
    $selTime = old('time', $prefill['time'] ?? ($appointment ? substr($appointment->time, 0, 5) : ''));
    $reason = old('reason', $prefill['reason'] ?? $appointment?->reason);
@endphp
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <a href="{{ route('patient.appointments.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> My appointments</a>
        <h1 class="page-title h2 mt-1 mb-0">{{ $appointment ? 'Reschedule your appointment' : 'Book an appointment' }}</h1>
        <div class="text-muted">Live availability, instant confirmation.</div>
    </div>
    @if($appointment)
        <div class="chip chip-soft"><i class="bi bi-calendar-event"></i> Currently {{ $appointment->date->format('D, j M') }} at {{ substr($appointment->time, 0, 5) }}</div>
    @endif
</div>

@unless($appointment)
{{-- Not sure who to see? Built-in Smart Doctor Finder --}}
<div class="card mb-4 overflow-hidden">
    <div class="card-body">
        <form class="d-flex flex-column flex-md-row gap-3 align-items-md-center" data-finder="compact" data-output="#bk-recs" data-url="{{ route('find-doctor.recommend') }}">
            <span class="ai-sparkle flex-none"><i class="bi bi-stars"></i></span>
            <div class="flex-grow-1">
                <div class="fw-bold text-body-emphasis">Not sure who to see?</div>
                <div class="small text-muted mb-2">Describe your problem and we'll suggest the best dermatologist and time.</div>
                <input class="form-control finder-text" maxlength="1000" placeholder="e.g. itchy red rash on both arms for two weeks" value="{{ $prefill['reason'] ?? '' }}">
            </div>
            <button type="submit" class="btn btn-gradient align-self-md-end"><i class="bi bi-stars"></i> Recommend</button>
        </form>
        <div id="bk-recs" class="d-none mt-3"></div>
    </div>
</div>
@endunless

<form method="POST" id="booking-form" class="row g-4"
      action="{{ $appointment ? route('patient.appointments.update', $appointment) : route('patient.appointments.store') }}"
      data-calendar-url="{{ url('/doctors/__ID__/calendar') }}" data-slots-tpl="{{ url('/doctors/__ID__/slots') }}"
      data-date="{{ $selDate }}" data-time="{{ $selTime }}"
      data-keep-date="{{ $appointment?->date->toDateString() }}" data-keep-time="{{ $appointment ? substr($appointment->time, 0, 5) : '' }}"
      data-keep-doctor="{{ $appointment?->doctor_id }}">
    @csrf
    @if($appointment) @method('PUT') @endif
    <input type="hidden" name="date" id="bk-date" value="{{ $selDate }}">

    <div class="col-lg-8">
        {{-- Step 1: doctor --}}
        <div class="card mb-4"><div class="card-body">
            <div class="book-step" data-step="1">
                <span class="num">1</span>
                <div class="content">
                    <h5 class="mb-1">Choose your dermatologist</h5>
                    <p class="small text-muted mb-3">Each card shows the doctor's specialty, fee and next free time.</p>
                    <div class="row g-3">
                        @foreach($doctors as $d)
                            @php($next = $d->nextAvailableSlots(1)[0] ?? null)
                            <div class="col-md-6">
                                <label class="pick-card">
                                    <input type="radio" name="doctor_id" value="{{ $d->id }}" required @checked($selDoctor == $d->id)
                                           data-name="{{ $d->name }}" data-fee="{{ number_format($d->consultation_fee, 0) }}">
                                    <span class="inner d-flex gap-3">
                                        <span class="check"><i class="bi bi-check-lg"></i></span>
                                        <span class="dc-avatar lg v{{ ($d->id % 4) + 1 }}">{{ $d->initials }}</span>
                                        <span class="d-block pe-4">
                                            <span class="d-block fw-bold text-body-emphasis">{{ $d->name }}</span>
                                            <span class="d-block small text-muted">{{ $d->specialty }}</span>
                                            <span class="d-flex flex-wrap gap-2 small mt-1">
                                                @if($d->average_rating)<span class="rating"><i class="bi bi-star-fill"></i> {{ $d->average_rating }}</span>@endif
                                                <span>{{ $d->experience_years }} yrs</span><span class="fw-semibold">Fee {{ number_format($d->consultation_fee, 0) }}</span>
                                            </span>
                                            <span class="d-inline-flex align-items-center gap-1 small mt-2 fw-semibold {{ $next ? 'text-success' : 'text-muted' }}">
                                                <i class="bi {{ $next ? 'bi-lightning-charge-fill' : 'bi-calendar-x' }}"></i>{{ $next ? 'Next: ' . $next['label'] : 'Fully booked for 2 weeks' }}
                                            </span>
                                        </span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div></div>

        {{-- Step 2: date --}}
        <div class="card mb-4" id="step-date"><div class="card-body">
            <div class="book-step" data-step="2">
                <span class="num">2</span>
                <div class="content">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div><h5 class="mb-1">Pick a day</h5><div class="small text-muted" id="bk-next">Choose a dermatologist to see their calendar.</div></div>
                        <div class="input-icon" style="max-width:210px" title="Need a later date?">
                            <i class="bi bi-calendar3"></i>
                            <input type="date" id="bk-other-date" class="form-control form-control-sm" min="{{ today()->toDateString() }}" aria-label="Other date">
                        </div>
                    </div>
                    <div class="date-strip" id="date-strip">
                        <div class="empty-state small w-100"><i class="bi bi-hand-index"></i>Select a dermatologist first.</div>
                    </div>
                </div>
            </div>
        </div></div>

        {{-- Step 3: time --}}
        <div class="card mb-4" id="step-time"><div class="card-body">
            <div class="book-step" data-step="3">
                <span class="num">3</span>
                <div class="content">
                    <h5 class="mb-1">Pick a time</h5>
                    <div id="slot-area"><div class="empty-state small"><i class="bi bi-clock"></i>Free times appear here.</div></div>
                </div>
            </div>
        </div></div>

        {{-- Step 4: reason --}}
        <div class="card"><div class="card-body">
            <div class="book-step done" data-step="4">
                <span class="num"><i class="bi bi-chat-left-text"></i></span>
                <div class="content">
                    <h5 class="mb-1">Reason for visit <span class="small text-muted fw-normal">(optional)</span></h5>
                    <p class="small text-muted mb-2">Helps your dermatologist prepare.</p>
                    <textarea name="reason" id="reason" class="form-control" rows="2" maxlength="255" placeholder="e.g. itchy rash on arms, mole check">{{ $reason }}</textarea>
                </div>
            </div>
        </div></div>
    </div>

    {{-- Summary --}}
    <div class="col-lg-4">
        <div class="card summary-card"><div class="card-body">
            <h5 class="mb-3">Appointment summary</h5>
            <div class="summary-row"><span class="ic"><i class="bi bi-person-badge"></i></span><div><div class="lbl">Dermatologist</div><div class="val empty" id="sum-doctor">Choose a dermatologist</div></div></div>
            <div class="summary-row"><span class="ic"><i class="bi bi-calendar3"></i></span><div><div class="lbl">Date</div><div class="val empty" id="sum-date">Pick a day</div></div></div>
            <div class="summary-row"><span class="ic"><i class="bi bi-clock"></i></span><div><div class="lbl">Time</div><div class="val empty" id="sum-time">Pick a time</div></div></div>
            <div class="summary-row"><span class="ic"><i class="bi bi-cash-coin"></i></span><div><div class="lbl">Consultation fee</div><div class="val" id="sum-fee">—</div></div></div>
            <button class="btn btn-gradient btn-lg w-100 mt-3" id="bk-submit" disabled>
                <i class="bi bi-check2-circle"></i> {{ $appointment ? 'Save new time' : 'Confirm booking' }}
            </button>
            <div class="small text-muted mt-3 d-flex gap-2"><i class="bi bi-info-circle"></i><span>You can reschedule or cancel online up to 2 hours before. Fees are paid at the clinic or online after your visit.</span></div>
        </div></div>
    </div>
</form>
@endsection
