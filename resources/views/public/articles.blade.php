@extends('layouts.app')
@section('title', 'Skin-care articles')

@section('hero')
<section class="page-hero">
    <span class="blob b2" style="opacity:.3"></span>
    <div class="container-xl position-relative">
        <span class="eyebrow" data-reveal><i class="bi bi-journal-text"></i> Learn</span>
        <h1 class="mb-2" data-reveal style="--d:.05s">Skin-care articles</h1>
        <p class="text-muted mb-0" data-reveal style="--d:.1s">Practical, dermatologist-written guides to keep your skin healthy.</p>
    </div>
</section>
@endsection

@section('content')
<div class="row g-4">
    @forelse($articles as $a)
        <div class="col-md-6 col-lg-4"><a href="{{ route('articles.show', $a) }}" class="card h-100 text-decoration-none"><div class="card-body d-flex flex-column">
            <span class="icon-tile {{ ['', 'indigo', 'coral', 'sky', 'amber'][$loop->index % 5] }} mb-3"><i class="bi bi-book"></i></span>
            <h5 class="mb-2">{{ $a->title }}</h5>
            <p class="small text-muted">{{ $a->summary }}</p>
            <div class="mt-auto d-flex justify-content-between small">
                <span class="text-muted"><i class="bi bi-calendar3"></i> {{ $a->created_at->format('d M Y') }}</span>
                <span class="fw-bold" style="color:var(--bs-link-color)">Read <i class="bi bi-arrow-right"></i></span>
            </div>
        </div></a></div>
    @empty
        <div class="col-12"><div class="card"><div class="empty-state"><i class="bi bi-journal"></i>No articles yet.</div></div></div>
    @endforelse
</div>
<div class="mt-4">{{ $articles->links('pagination::bootstrap-5') }}</div>
@endsection
