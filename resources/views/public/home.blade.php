@extends('layouts.app')
@section('title', 'Specialist skin care, supported by AI')
@php
    $nextByDoctor = $doctors->mapWithKeys(fn ($d) => [$d->id => $d->nextAvailableSlots(1)[0] ?? null]);
    $soonest = $nextByDoctor->filter()->sortBy(fn ($s) => $s['date'] . ' ' . $s['time'])->first();
    $svcIcon = function ($s) {
        $n = strtolower($s->name . ' ' . $s->category);
        foreach (['biopsy' => 'bi-eyedropper', 'laser' => 'bi-lightning-charge', 'peel' => 'bi-droplet-half', 'mole' => 'bi-search-heart',
                  'tele' => 'bi-camera-video', 'online' => 'bi-camera-video', 'follow' => 'bi-arrow-repeat', 'cosmetic' => 'bi-stars',
                  'procedure' => 'bi-bandaid', 'check' => 'bi-clipboard2-pulse'] as $k => $i) {
            if (str_contains($n, $k)) return $i;
        }
        return 'bi-heart-pulse';
    };
    $tileColors = ['', 'indigo', 'coral', 'sky', 'amber'];
@endphp

@section('hero')
<section class="dc-hero-wrap">
    <span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
    <div class="container-xl position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="pill-badge mb-4" data-reveal><span class="new">NEW</span> Smart Doctor Finder: describe it, we match you</div>
                <h1 class="dc-hero-title mb-4" data-reveal style="--d:.08s">Expert skin care,<br><span class="dc-gradient-text">guided by AI.</span></h1>
                <p class="dc-hero-lead mb-4" data-reveal style="--d:.16s">Tell us what's bothering your skin. We'll recommend the right dermatologist,
                    show you the earliest free appointment, and our AI helps your doctor analyse lesions faster.</p>
                <div class="d-flex flex-wrap gap-2 mb-4" data-reveal style="--d:.24s">
                    <a href="{{ route('find-doctor') }}" class="btn btn-gradient btn-lg"><i class="bi bi-stars"></i> Find my doctor</a>
                    @auth
                        @if(auth()->user()->hasRole('patient'))
                            <a href="{{ route('patient.appointments.create') }}" class="btn btn-outline-secondary btn-lg bg-body"><i class="bi bi-calendar-plus"></i> Book appointment</a>
                        @endif
                    @else
                        <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg bg-body">Create free account</a>
                    @endauth
                </div>
                <div class="d-flex align-items-center gap-3" data-reveal style="--d:.32s">
                    <div class="avatar-stack">
                        @foreach($doctors as $i => $d)<span class="dc-avatar v{{ ($d->id % 4) + 1 }}" title="{{ $d->name }}">{{ $d->initials }}</span>@endforeach
                    </div>
                    <div class="small lh-sm">
                        <div class="fw-bold text-body-emphasis">{{ $stats['doctors'] }} specialist dermatologists</div>
                        <div class="text-muted">@if($stats['rating'])<span class="rating"><i class="bi bi-star-fill"></i> {{ $stats['rating'] }}</span> average patient rating @else Board-certified specialists @endif</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 position-relative">
                @if($soonest)
                    <div class="float-chip d-none d-md-flex" style="top:-28px; right:8%">
                        <span class="ic" style="background:linear-gradient(135deg,#10b981,#0d9488)"><i class="bi bi-calendar-check"></i></span>
                        <span><span class="text-muted">Next free slot</span><b>{{ $soonest['label'] }}</b></span>
                    </div>
                @endif
                <div class="float-chip d-none d-md-flex" style="bottom:-52px; right:4%; animation-delay:-3s">
                    <span class="ic" style="background:linear-gradient(135deg,#6366f1,#a855f7)"><i class="bi bi-shield-lock"></i></span>
                    <span><span class="text-muted">Private &amp; secure</span><b>Reviewed by a doctor</b></span>
                </div>
                <form class="finder-card" data-reveal style="--d:.2s" method="GET" action="{{ route('find-doctor') }}">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="ai-sparkle"><i class="bi bi-stars"></i></span>
                        <div><h5 class="mb-0">Which doctor should I see?</h5><div class="small text-muted">Describe your problem in your own words</div></div>
                    </div>
                    <textarea name="q" class="form-control finder-input mb-3" maxlength="1000" required
                              placeholder="e.g. A mole on my back has got bigger and sometimes itches…"></textarea>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach(['Itchy red rash on my arms' => 'bi-bandaid', 'A mole changed colour' => 'bi-search-heart', 'Acne on my face' => 'bi-droplet-half', 'Hair falling out' => 'bi-scissors'] as $ex => $ic)
                            <button type="button" class="chip" onclick="this.form.q.value='{{ $ex }}';this.form.submit()"><i class="bi {{ $ic }}"></i>{{ $ex }}</button>
                        @endforeach
                    </div>
                    <button class="btn btn-gradient w-100 btn-lg"><i class="bi bi-search"></i> Get my recommendation</button>
                    <div class="small text-muted text-center mt-2"><i class="bi bi-lock"></i> Free · no account needed · not a diagnosis</div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('content')
{{-- Stats --}}
<section class="stat-band row g-0 mb-5" data-reveal style="margin-top:-1.2rem">
    <div class="col-6 col-md-3 item"><div class="val"><span data-count="{{ $stats['doctors'] }}">0</span></div><div class="lbl">Dermatologists</div></div>
    <div class="col-6 col-md-3 item"><div class="val"><span data-count="{{ max($stats['patients'], 1) }}" data-suffix="+">0</span></div><div class="lbl">Patients cared for</div></div>
    @if($stats['rating'])
        <div class="col-6 col-md-3 item"><div class="val"><span data-count="{{ $stats['rating'] }}" data-decimals="1">0</span><span class="rating fs-4"> ★</span></div><div class="lbl">Patient rating</div></div>
    @else
        <div class="col-6 col-md-3 item"><div class="val"><span data-count="{{ $stats['services'] }}">0</span></div><div class="lbl">Services offered</div></div>
    @endif
    <div class="col-6 col-md-3 item"><div class="val">24/7</div><div class="lbl">AI assistant</div></div>
</section>

{{-- Problems we treat --}}
<section class="mb-5 pt-3">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div data-reveal><span class="eyebrow"><i class="bi bi-heart-pulse"></i> What we treat</span>
            <h2 class="section-title mb-1">What's bothering your skin?</h2>
            <p class="section-sub mb-0">Pick a topic and we'll show the best-matched dermatologist and their earliest free time.</p></div>
        <a href="{{ route('find-doctor') }}" class="btn btn-soft" data-reveal>Describe it instead <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        @foreach(array_slice($conditions, 0, 8, true) as $key => $c)
            <div class="col-12 col-sm-6 col-md-4 col-lg-3" data-reveal style="--d:{{ $loop->index * 0.05 }}s">
                <a class="condition-tile" href="{{ route('find-doctor', ['q' => $c['label']]) }}">
                    <span class="icon-tile {{ $tileColors[$loop->index % 5] }}"><i class="bi {{ $c['icon'] }}"></i></span>
                    <span>{{ $c['label'] }}</span><i class="bi bi-arrow-right arrow"></i>
                </a>
            </div>
        @endforeach
    </div>
</section>

{{-- How it works --}}
<section class="mb-5 pt-4">
    <div class="text-center mb-4" data-reveal><span class="eyebrow"><i class="bi bi-signpost-split"></i> How it works</span>
        <h2 class="section-title">From worry to care in four steps</h2></div>
    <div class="row g-3 steps">
        @foreach([
            ['bi-chat-square-heart', 'Describe your problem', 'Type what you notice. Our finder recognises the problem area and any warning signs.', ''],
            ['bi-person-check', 'Get matched', 'We rank our dermatologists by specialty, ratings and how soon they are free.', 'indigo'],
            ['bi-calendar2-check', 'Book in seconds', 'Pick a time from the live calendar. Reschedule or cancel online any time.', 'sky'],
            ['bi-cpu', 'AI-assisted review', 'Your doctor can use AI lesion analysis with a heatmap, then confirms the result.', 'coral'],
        ] as $i => [$icon, $title, $text, $color])
            <div class="col-sm-6 col-lg-3"><div class="card h-100 card-hover"><div class="step-card">
                <span class="n">0{{ $i + 1 }}</span>
                <span class="icon-tile {{ $color }} mb-3"><i class="bi {{ $icon }}"></i></span>
                <h5 class="mb-2">{{ $title }}</h5><p class="small text-muted mb-0">{{ $text }}</p>
            </div></div></div>
        @endforeach
    </div>
</section>

{{-- Doctors --}}
<section class="mb-5 pt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div data-reveal><span class="eyebrow"><i class="bi bi-person-badge"></i> Our team</span>
            <h2 class="section-title mb-0">Meet our dermatologists</h2></div>
        <a href="{{ route('doctors') }}" class="btn btn-outline-secondary" data-reveal>All doctors <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        @foreach($doctors as $d)
            @php($next = $nextByDoctor[$d->id])
            <div class="col-md-6 col-lg-3"><div class="card doc-card h-100 card-hover">
                <div class="cover"></div>
                <div class="card-body pt-0 d-flex flex-column">
                    <span class="dc-avatar lg v{{ ($d->id % 4) + 1 }} mb-3">{{ $d->initials }}</span>
                    <h5 class="mb-0">{{ $d->name }}</h5>
                    <div class="small text-muted mb-2">{{ $d->specialty }}</div>
                    <div class="meta-row mb-3">
                        @if($d->average_rating)<span class="rating"><i class="bi bi-star-fill"></i> {{ $d->average_rating }}</span>@endif
                        <span><i class="bi bi-briefcase"></i> {{ $d->experience_years }} yrs</span>
                        <span><i class="bi bi-cash-coin"></i> {{ number_format($d->consultation_fee, 0) }}</span>
                    </div>
                    <div class="mt-auto">
                        @if($next)<div class="next-slot mb-3"><span class="live"></span>Next: {{ $next['label'] }}</div>
                        @else<div class="next-slot mb-3 text-muted"><i class="bi bi-calendar-x"></i> Fully booked</div>@endif
                        <a href="{{ route('doctors.show', $d) }}" class="btn btn-outline-primary btn-sm w-100">Profile &amp; availability</a>
                    </div>
                </div>
            </div></div>
        @endforeach
    </div>
</section>

{{-- AI section --}}
<section class="mb-5 pt-4">
    <div class="card overflow-hidden"><div class="row g-0">
        <div class="col-lg-6 p-4 p-lg-5 align-self-center">
            <span class="eyebrow"><i class="bi bi-cpu"></i> Doctor + AI</span>
            <h2 class="section-title mb-3">AI that helps your doctor see more</h2>
            <p class="text-muted mb-4">Our deep-learning model was trained on thousands of dermatoscopic images. It checks photo quality,
                estimates the lesion type and risk level, and highlights the area it focused on. A dermatologist always reviews and confirms the result.</p>
            <div class="d-flex flex-column gap-2 mb-4">
                @foreach([['Benign nevus (mole)', 71, false], ['Seborrhoeic keratosis', 18, false], ['Melanoma', 7, true], ['Other', 4, false]] as [$lbl, $p, $flag])
                    <div class="prob-row"><span class="fw-semibold small">{{ $lbl }}</span>
                        <div class="prob-bar {{ $loop->first ? 'top' : '' }}"><div data-w="{{ $p }}" style="width:0"></div></div><span class="small fw-bold">{{ $p }}%</span></div>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="chip chip-soft"><i class="bi bi-image"></i> Image quality check</span>
                <span class="chip chip-soft"><i class="bi bi-fire"></i> Grad-CAM heatmap</span>
                <span class="chip chip-soft"><i class="bi bi-person-check"></i> Human in the loop</span>
            </div>
            <div class="small text-muted mt-3">Illustration only. Real results are visible to you after a dermatologist has reviewed them.</div>
        </div>
        <div class="col-lg-6 p-4 p-lg-5 d-flex align-items-center" style="background:var(--dc-grad-soft)">
            <div class="scan-visual w-100" data-reveal>
                <span class="heat"></span><span class="lesion"></span><span class="line"></span>
                <span class="corner tl"></span><span class="corner tr"></span><span class="corner bl"></span><span class="corner br"></span>
            </div>
        </div>
    </div></div>
</section>

{{-- Services --}}
<section class="mb-5 pt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div data-reveal><span class="eyebrow"><i class="bi bi-grid"></i> Services</span><h2 class="section-title mb-0">Care for every skin concern</h2></div>
        <a href="{{ route('services') }}" class="btn btn-outline-secondary" data-reveal>All services &amp; fees <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        @foreach($services as $s)
            <div class="col-md-6 col-lg-4"><div class="card h-100 card-hover"><div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="icon-tile {{ $tileColors[$loop->index % 5] }}"><i class="bi {{ $svcIcon($s) }}"></i></span>
                    <span class="chip chip-soft">{{ $s->category }}</span>
                </div>
                <h5 class="mb-2">{{ $s->name }}</h5>
                <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($s->description, 110) }}</p>
                <div class="mt-auto fw-bold text-body-emphasis fs-5">{{ number_format($s->price, 0) }} <span class="small text-muted fw-normal">fee</span></div>
            </div></div></div>
        @endforeach
    </div>
</section>

{{-- Articles --}}
@if($articles->count())
<section class="mb-5 pt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div data-reveal><span class="eyebrow"><i class="bi bi-journal-text"></i> Learn</span><h2 class="section-title mb-0">Skin-care articles</h2></div>
        <a href="{{ route('articles') }}" class="btn btn-outline-secondary" data-reveal>All articles <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        @foreach($articles as $a)
            <div class="col-md-4"><a href="{{ route('articles.show', $a) }}" class="card h-100 text-decoration-none"><div class="card-body">
                <span class="icon-tile {{ $tileColors[($loop->index + 1) % 5] }} mb-3"><i class="bi bi-book"></i></span>
                <h5 class="mb-2">{{ $a->title }}</h5>
                <p class="small text-muted mb-3">{{ $a->summary }}</p>
                <span class="small fw-bold" style="color:var(--bs-link-color)">Read article <i class="bi bi-arrow-right"></i></span>
            </div></a></div>
        @endforeach
    </div>
</section>
@endif

{{-- CTA --}}
<section class="cta-band mt-5" data-reveal>
    <div class="row align-items-center g-4 position-relative" style="z-index:1">
        <div class="col-lg-8"><h2 class="section-title mb-2">Not sure where to start?</h2>
            <p class="mb-0">Describe your skin problem and get a matched dermatologist with their next free time, in under a minute.</p></div>
        <div class="col-lg-4 text-lg-end"><a href="{{ route('find-doctor') }}" class="btn btn-white btn-lg"><i class="bi bi-stars"></i> Try the doctor finder</a></div>
    </div>
</section>
@endsection
