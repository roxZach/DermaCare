@extends('layouts.app')
@section('title', $article->title)
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <a href="{{ route('articles') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> All articles</a>
    <h1 class="page-title display-6 mt-2 mb-2" data-reveal>{{ $article->title }}</h1>
    <p class="lead text-muted" data-reveal style="--d:.05s">{{ $article->summary }}</p>
    <div class="small text-muted mb-4" data-reveal style="--d:.1s"><i class="bi bi-calendar3"></i> {{ $article->created_at->format('d M Y') }}</div>
    <div class="card"><div class="card-body p-4 p-lg-5 article-body" style="font-size:1.05rem;line-height:1.8">{!! nl2br(e($article->body)) !!}</div></div>
    <div class="cta-band mt-4 p-4" data-reveal>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index:1">
            <div><h4 class="mb-1 text-white">Worried about your skin?</h4><div class="small" style="color:rgba(255,255,255,.85)">Get matched with the right dermatologist in under a minute.</div></div>
            <a href="{{ route('find-doctor') }}" class="btn btn-white"><i class="bi bi-stars"></i> Find my doctor</a>
        </div>
    </div>
</div></div>
@endsection
