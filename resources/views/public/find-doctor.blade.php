@extends('layouts.app')
@section('title', 'Smart Doctor Finder')

@section('hero')
<section class="page-hero">
    <span class="blob b1" style="opacity:.35"></span><span class="blob b2" style="opacity:.3"></span>
    <div class="container-xl position-relative">
        <div class="row justify-content-center"><div class="col-lg-9 text-center">
            <span class="pill-badge mb-3" data-reveal><span class="new">AI</span> Smart Doctor Finder</span>
            <h1 class="mb-2" data-reveal style="--d:.06s">Find the <span class="dc-gradient-text">right dermatologist</span>, at the earliest time</h1>
            <p class="text-muted mb-4" data-reveal style="--d:.12s">Describe your skin problem in your own words. We'll recognise the problem area, check for warning signs,
                and match you with the best-fitting doctor and their next free appointments.</p>

            <form class="finder-card text-start" data-finder="full" data-output="#finder-results" data-url="{{ route('find-doctor.recommend') }}"
                  @if($q) data-autorun @endif data-reveal style="--d:.18s">
                <label for="problem" class="form-label d-flex align-items-center gap-2"><i class="bi bi-chat-square-heart text-primary"></i> What's going on with your skin?</label>
                <textarea id="problem" class="form-control finder-input finder-text mb-3" maxlength="1000"
                          placeholder="Where is it, what does it look like, how long has it been there, has it changed? e.g. &quot;A dark mole on my shoulder has grown and bled a little last week&quot;">{{ $q }}</textarea>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="small text-muted align-self-center me-1">Try:</span>
                    @foreach([
                        'A mole on my back changed colour and bleeds sometimes',
                        'Itchy dry red patches on my elbows for a month',
                        'Painful acne on my cheeks and jaw',
                        'My hair is thinning and falling out',
                        'Dark patches on my face after the sun',
                        'My baby has a rash in the nappy area',
                    ] as $ex)
                        <button type="button" class="chip" data-example="{{ $ex }}">{{ \Illuminate\Support\Str::limit($ex, 34) }}</button>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <span class="small text-muted"><i class="bi bi-shield-lock"></i> Guidance only, not a diagnosis. <span class="d-none d-md-inline">Ctrl + Enter to search.</span></span>
                    <button type="submit" class="btn btn-gradient btn-lg px-4"><i class="bi bi-stars"></i> Find my doctor</button>
                </div>
            </form>
        </div></div>
    </div>
</section>
@endsection

@section('content')
<div id="finder-results" class="pt-2 {{ $q ? '' : 'd-none' }}"></div>

<section class="pt-4" id="finder-browse">
    <h5 class="mb-3" data-reveal>Or browse by problem area</h5>
    <div class="row g-3">
        @foreach($conditions as $key => $c)
            <div class="col-12 col-sm-6 col-md-4 col-lg-3" data-reveal style="--d:{{ $loop->index * 0.04 }}s">
                <a href="#" class="condition-tile" data-browse="{{ $c['label'] }}">
                    <span class="icon-tile {{ ['', 'indigo', 'coral', 'sky', 'amber'][$loop->index % 5] }}"><i class="bi {{ $c['icon'] }}"></i></span>
                    <span>{{ $c['label'] }}</span><i class="bi bi-arrow-right arrow"></i>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endsection

@push('scripts')
<script>
window.DC_FINDER = { patient: {{ auth()->user()?->hasRole('patient') ? 'true' : 'false' }} };
$(document).on('click', '[data-browse]', function (e) {
    e.preventDefault();
    $('#problem').val($(this).data('browse'));
    $('[data-finder]').trigger('submit');
});
</script>
@endpush
