@extends('layouts.app')
@section('title', 'Verify your email')
@section('content')
<div class="auth-wrap"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
    <div class="card"><div class="card-body p-4 p-md-5 text-center">
        <span class="ai-sparkle mb-3" style="width:56px;height:56px;font-size:1.5rem;border-radius:18px"><i class="bi bi-envelope-check"></i></span>
        <h1 class="h3 mb-2">Verify your email</h1>
        <p class="text-muted">Enter the 6-digit code sent to <strong class="text-body-emphasis">{{ $user->email }}</strong>. The code expires in 10 minutes.</p>
        @if($demoCode)
            <div class="alert alert-info small text-start"><i class="bi bi-info-circle"></i> Demo mode (no mail server configured):
                your code is <strong class="fs-6">{{ $demoCode }}</strong>. It is also written to <code>storage/logs/laravel.log</code>.</div>
        @endif
        <form method="POST" action="{{ route('otp.verify') }}">@csrf
            <input name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="form-control form-control-lg text-center mb-3 fw-bold"
                   style="letter-spacing:.6em;font-size:1.6rem" placeholder="••••••" required autofocus>
            <button class="btn btn-gradient btn-lg w-100">Verify</button>
        </form>
        <form method="POST" action="{{ route('otp.resend') }}" class="mt-3">@csrf<button class="btn btn-link btn-sm p-0">Didn't get it? Send a new code</button></form>
    </div></div>
</div></div></div>
@endsection
