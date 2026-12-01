@extends('layouts.app')
@section('title', 'Services')

@section('hero')
<section class="page-hero">
    <span class="blob b1" style="opacity:.3"></span>
    <div class="container-xl position-relative">
        <span class="eyebrow" data-reveal><i class="bi bi-grid"></i> Services</span>
        <h1 class="mb-2" data-reveal style="--d:.05s">Services &amp; fees</h1>
        <p class="text-muted mb-0" data-reveal style="--d:.1s">Transparent pricing for every treatment and procedure offered at our clinic.</p>
        <div class="d-flex flex-wrap gap-2 mt-3" data-reveal style="--d:.15s">
            @foreach($services->keys() as $cat)<a href="#cat-{{ \Illuminate\Support\Str::slug($cat) }}" class="chip">{{ $cat }}</a>@endforeach
        </div>
    </div>
</section>
@endsection

@section('content')
@foreach($services as $category => $items)
    <h4 class="mt-4 mb-3 d-flex align-items-center gap-2" id="cat-{{ \Illuminate\Support\Str::slug($category) }}" data-reveal>
        <span class="icon-tile" style="width:38px;height:38px;font-size:1rem"><i class="bi bi-bookmark-star"></i></span>{{ $category }}
        <span class="badge text-bg-light border fw-semibold">{{ $items->count() }}</span></h4>
    <div class="row g-3 mb-2">
        @foreach($items as $s)
            <div class="col-md-6 col-lg-4"><div class="card h-100 card-hover"><div class="card-body d-flex flex-column">
                <h6 class="mb-2">{{ $s->name }}</h6>
                <p class="small text-muted mb-3">{{ $s->description }}</p>
                <div class="mt-auto d-flex justify-content-between align-items-center">
                    <span class="fs-5 fw-bold text-body-emphasis">{{ number_format($s->price, 0) }}</span>
                    <a href="{{ route('find-doctor', ['q' => $s->name]) }}" class="btn btn-soft btn-sm">Find a doctor <i class="bi bi-arrow-right"></i></a>
                </div>
            </div></div></div>
        @endforeach
    </div>
@endforeach
@endsection
