@extends('layouts.app')
@section('title', 'Dermatologists')

@section('hero')
<section class="page-hero">
    <span class="blob b2" style="opacity:.3"></span>
    <div class="container-xl position-relative">
        <span class="eyebrow" data-reveal><i class="bi bi-person-badge"></i> Our specialists</span>
        <h1 class="mb-2" data-reveal style="--d:.05s">Find a dermatologist</h1>
        <p class="text-muted mb-4" data-reveal style="--d:.1s">Search by name or specialty, or let the <a href="{{ route('find-doctor') }}">Smart Doctor Finder</a> match you from your symptoms.</p>
        <form class="row g-2 align-items-center" method="GET" data-reveal style="--d:.15s">
            <div class="col-md-7 col-lg-6"><div class="input-icon"><i class="bi bi-search"></i>
                <input name="q" value="{{ $q }}" class="form-control form-control-lg" placeholder="Search by name or specialty" list="specialties"></div></div>
            <datalist id="specialties">@foreach($specialties as $s)<option value="{{ $s }}">@endforeach</datalist>
            <div class="col-auto"><button class="btn btn-primary btn-lg">Search</button></div>
            @if($q)<div class="col-auto"><a href="{{ route('doctors') }}" class="btn btn-link">Clear</a></div>@endif
        </form>
        <div class="d-flex flex-wrap gap-2 mt-3" data-reveal style="--d:.2s">
            @foreach($specialties as $s)
                <a href="{{ route('doctors', ['q' => $s]) }}" class="chip {{ $q === $s ? 'active' : '' }}">{{ $s }}</a>
            @endforeach
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="text-muted small">{{ $doctors->count() }} {{ \Illuminate\Support\Str::plural('dermatologist', $doctors->count()) }}{{ $q ? ' matching “' . $q . '”' : '' }}</div>
</div>
<div class="row g-4">
    @forelse($doctors as $d)
        @php($next = $d->nextAvailableSlots(1)[0] ?? null)
        <div class="col-md-6 col-lg-4"><div class="card doc-card h-100 card-hover">
            <div class="cover"></div>
            <div class="card-body pt-0 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <span class="dc-avatar lg v{{ ($d->id % 4) + 1 }}">{{ $d->initials }}</span>
                    @if($d->average_rating)
                        <span class="chip chip-soft"><span class="rating"><i class="bi bi-star-fill"></i> {{ $d->average_rating }}</span> <span class="text-muted">({{ $d->reviews->count() }})</span></span>
                    @else
                        <span class="chip chip-soft">New</span>
                    @endif
                </div>
                <h5 class="mb-0">{{ $d->name }}</h5>
                <div class="text-muted small mb-1">{{ $d->specialty }}</div>
                <div class="small mb-2">{{ $d->qualifications }}</div>
                <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($d->bio, 100) }}</p>
                <div class="meta-row mb-3">
                    <span><i class="bi bi-briefcase"></i> {{ $d->experience_years }} years</span>
                    <span><i class="bi bi-cash-coin"></i> Fee {{ number_format($d->consultation_fee, 0) }}</span>
                </div>
                <div class="mt-auto">
                    @if($next)<div class="next-slot mb-3"><span class="live"></span>Next free: {{ $next['label'] }}</div>
                    @else<div class="next-slot mb-3"><i class="bi bi-calendar-x"></i> Fully booked for 2 weeks</div>@endif
                    <div class="d-flex gap-2">
                        <a href="{{ route('doctors.show', $d) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Profile &amp; availability</a>
                        @if(auth()->user()?->hasRole('patient'))
                            <a href="{{ route('patient.appointments.create', ['doctor' => $d->id]) }}" class="btn btn-primary btn-sm">Book</a>
                        @endif
                    </div>
                </div>
            </div>
        </div></div>
    @empty
        <div class="col-12"><div class="card"><div class="empty-state"><i class="bi bi-search"></i>No dermatologists match your search.
            <div class="mt-3"><a href="{{ route('find-doctor', ['q' => $q]) }}" class="btn btn-soft btn-sm"><i class="bi bi-stars"></i> Try the Smart Doctor Finder</a></div></div></div></div>
    @endforelse
</div>
@endsection
