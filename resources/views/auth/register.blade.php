@extends('layouts.app')
@section('title', 'Register')
@section('content')
<div class="auth-wrap"><div class="row justify-content-center"><div class="col-xl-11">
<div class="auth-card" data-reveal><div class="row g-0">
    <div class="col-lg-4 d-none d-lg-block">
        <div class="auth-side d-flex flex-column">
            <span class="dc-logo mb-4" style="background:rgba(255,255,255,.2);box-shadow:none"><i class="bi bi-shield-plus"></i></span>
            <h2 class="mb-3">Join DermaCare</h2>
            <p class="mb-4">Create your free patient account in under a minute.</p>
            <ul class="check-list mb-auto">
                <li><i class="bi bi-check-lg"></i>Smart doctor matching from your symptoms</li>
                <li><i class="bi bi-check-lg"></i>Online booking with real-time slots</li>
                <li><i class="bi bi-check-lg"></i>Teledermatology: send photos to a specialist</li>
                <li><i class="bi bi-check-lg"></i>AI-assisted, doctor-verified reports</li>
            </ul>
        </div>
    </div>
    <div class="col-lg-8"><div class="p-4 p-md-5">
        <h1 class="h3 mb-1">Create a patient account</h1>
        <p class="text-muted mb-4">We will send a 6-digit code to your email to verify it. Already registered? <a href="{{ route('login') }}" class="fw-semibold">Log in</a></p>
        <form method="POST" action="{{ route('register') }}" class="row g-3">@csrf
            <div class="col-md-6"><label class="form-label">Full name</label><div class="input-icon"><i class="bi bi-person"></i><input name="name" value="{{ old('name') }}" class="form-control" required autocomplete="name"></div></div>
            <div class="col-md-6"><label class="form-label">Email</label><div class="input-icon"><i class="bi bi-envelope"></i><input type="email" name="email" value="{{ old('email') }}" class="form-control" required autocomplete="email"></div></div>
            <div class="col-md-6"><label class="form-label">Phone</label><div class="input-icon"><i class="bi bi-telephone"></i><input name="phone" value="{{ old('phone') }}" class="form-control" required autocomplete="tel"></div></div>
            <div class="col-6 col-md-3"><label class="form-label">Date of birth</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control" required max="{{ today()->toDateString() }}"></div>
            <div class="col-6 col-md-3"><label class="form-label">Gender</label>
                <select name="gender" class="form-select" required><option value="">Choose</option>
                    @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}" @selected(old('gender') === $k)>{{ $v }}</option>@endforeach
                </select></div>
            <div class="col-md-6"><label class="form-label">Password</label><div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
                <div class="form-text">At least 8 characters.</div></div>
            <div class="col-md-6"><label class="form-label">Confirm password</label><div class="input-icon"><i class="bi bi-lock-fill"></i><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div></div>
            <div class="col-12 mt-4"><button class="btn btn-gradient btn-lg px-5">Create account <i class="bi bi-arrow-right"></i></button></div>
        </form>
    </div></div>
</div></div>
</div></div></div>
@endsection
