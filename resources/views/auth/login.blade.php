@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="auth-wrap"><div class="row justify-content-center"><div class="col-xl-10">
<div class="auth-card" data-reveal><div class="row g-0">
    <div class="col-lg-5 d-none d-lg-block">
        <div class="auth-side d-flex flex-column">
            <span class="dc-logo mb-4" style="background:rgba(255,255,255,.2);box-shadow:none"><i class="bi bi-shield-plus"></i></span>
            <h2 class="mb-3">Welcome back</h2>
            <p class="mb-4">Your skin health, in one place.</p>
            <ul class="check-list mb-auto">
                <li><i class="bi bi-check-lg"></i>Book and reschedule appointments with live availability</li>
                <li><i class="bi bi-check-lg"></i>Get doctor-verified AI lesion reports</li>
                <li><i class="bi bi-check-lg"></i>Track lesions over time on your body map</li>
                <li><i class="bi bi-check-lg"></i>Pay bills and download prescriptions</li>
            </ul>
            <div class="small mt-4" style="opacity:.8"><i class="bi bi-shield-lock"></i> Private, and only shared with your care team.</div>
        </div>
    </div>
    <div class="col-lg-7"><div class="p-4 p-md-5">
        <h1 class="h3 mb-1">Log in</h1>
        <p class="text-muted mb-4">New patient? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a></p>
        <form method="POST" action="{{ route('login') }}">@csrf
            <div class="mb-3"><label class="form-label" for="email">Email</label>
                <div class="input-icon"><i class="bi bi-envelope"></i><input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg" required autofocus autocomplete="email"></div></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label>
                <div class="input-icon"><i class="bi bi-lock"></i><input type="password" id="password" name="password" class="form-control form-control-lg" required autocomplete="current-password"></div></div>
            <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Remember me</label></div>
            <button class="btn btn-gradient btn-lg w-100">Log in <i class="bi bi-arrow-right"></i></button>
        </form>
        @if(config('app.debug'))
            <div class="mt-4 p-3 rounded-4" style="background:var(--dc-surface-2);border:1px dashed var(--dc-border)">
                <div class="small fw-bold text-body-emphasis mb-2"><i class="bi bi-magic"></i> Demo accounts <span class="fw-normal text-muted">(password: <code>password</code>, click to fill)</span></div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach(['patient@dermacare.test' => 'Patient', 'dr.rahman@dermacare.test' => 'Dermatologist', 'reception@dermacare.test' => 'Reception', 'lab@dermacare.test' => 'Lab', 'admin@dermacare.test' => 'Admin'] as $em => $role)
                        <button type="button" class="chip" data-demo="{{ $em }}">{{ $role }}</button>
                    @endforeach
                </div>
            </div>
        @endif
    </div></div>
</div></div>
</div></div></div>
@endsection
@push('scripts')
<script>
$('[data-demo]').on('click', function () { $('#email').val($(this).data('demo')); $('#password').val('password').trigger('focus'); });
</script>
@endpush
