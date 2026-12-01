<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0d9488">
    <title>@yield('title', 'DermaCare AI') · DermaCare AI</title>
    {{-- Apply the saved colour theme before the first paint (no flash) --}}
    <script>try { var t = localStorage.getItem('dc-theme'); if (t) document.documentElement.setAttribute('data-bs-theme', t); } catch (e) {}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Web font is optional: offline the system font is used --}}
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v=2" rel="stylesheet">
    @stack('head')
</head>
<body>
<div id="dc-progress"></div>
@php
    $u = auth()->user();
    // [route name, label, icon, active pattern]
    $links = match (true) {
        ! $u => [
            ['home', 'Home', 'bi-house', 'home'],
            ['find-doctor', 'Find a doctor', 'bi-stars', 'find-doctor'],
            ['services', 'Services', 'bi-grid', 'services'],
            ['doctors', 'Dermatologists', 'bi-person-badge', 'doctors*'],
            ['articles', 'Articles', 'bi-journal-text', 'articles*'],
        ],
        $u->role === 'patient' => [
            ['patient.dashboard', 'Dashboard', 'bi-grid-1x2', 'patient.dashboard'],
            ['find-doctor', 'Find a doctor', 'bi-stars', 'find-doctor'],
            ['patient.appointments.index', 'Appointments', 'bi-calendar2-week', 'patient.appointments.*'],
            ['patient.tele.index', 'Teledermatology', 'bi-camera-video', 'patient.tele.*'],
            ['patient.lesions', 'My lesions', 'bi-person-bounding-box', 'patient.lesions'],
            ['patient.reports', 'Reports', 'bi-file-earmark-medical', 'patient.reports'],
            ['patient.history', 'History', 'bi-clock-history', 'patient.history'],
            ['patient.bills.index', 'Bills', 'bi-credit-card', 'patient.bills.*'],
        ],
        $u->role === 'dermatologist' => [
            ['doctor.dashboard', 'Dashboard', 'bi-grid-1x2', 'doctor.dashboard'],
            ['doctor.schedule', 'Schedule', 'bi-calendar3', 'doctor.schedule'],
            ['doctor.patients', 'Patients', 'bi-people', 'doctor.patients*'],
            ['doctor.analyses.pending', 'AI reviews', 'bi-cpu', 'doctor.analyses.*'],
            ['doctor.tele.index', 'Teledermatology', 'bi-camera-video', 'doctor.tele.*'],
            ['doctor.biopsy.index', 'Biopsies', 'bi-eyedropper', 'doctor.biopsy.*'],
        ],
        $u->role === 'receptionist' => [
            ['reception.dashboard', 'Front desk', 'bi-grid-1x2', 'reception.dashboard'],
            ['reception.patients', 'Patients', 'bi-people', 'reception.patients*'],
            ['reception.appointments', 'Appointments', 'bi-calendar2-week', 'reception.appointments*'],
            ['reception.invoices.index', 'Invoices', 'bi-receipt', 'reception.invoices.*'],
        ],
        $u->role === 'lab' => [
            ['lab.dashboard', 'Pending orders', 'bi-hourglass-split', 'lab.dashboard'],
            ['lab.history', 'Report history', 'bi-archive', 'lab.history'],
        ],
        $u->role === 'admin' => [
            ['admin.dashboard', 'Analytics', 'bi-graph-up-arrow', 'admin.dashboard'],
            ['admin.users.index', 'Users', 'bi-people', 'admin.users.*'],
        ],
        default => [],
    };
    $avatarVariant = 'v' . ((($u->id ?? 0) % 4) + 1);
    $initials = $u ? collect(preg_split('/\s+/', trim(preg_replace('/^(dr\.?)\s+/i', '', $u->name))))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('') : '';
@endphp
<nav class="navbar navbar-expand-lg dc-nav sticky-top" id="dc-nav">
    <div class="container-xl">
        <a class="navbar-brand dc-brand" href="{{ $u ? route('dashboard') : route('home') }}">
            <span class="dc-logo"><i class="bi bi-shield-plus"></i></span>
            <span>DermaCare <span class="dc-ai">AI</span></span>
        </a>
        <div class="d-flex align-items-center gap-2 d-lg-none ms-auto me-1">
            <button class="dc-icon-btn theme-toggle" type="button" data-theme-toggle title="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
        </div>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><i class="bi bi-list fs-3"></i></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav mx-auto gap-lg-1">
                @foreach($links as [$route, $label, $icon, $pattern])
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }} {{ $route === 'find-doctor' ? 'nav-highlight' : '' }}" href="{{ route($route) }}">
                            <i class="bi {{ $icon }}"></i>{{ $label }}
                        </a>
                    </li>
                @endforeach
                @if($u && $u->role === 'admin')
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.doctors.*', 'admin.services.*', 'admin.articles.*') ? 'active' : '' }}" href="#" data-bs-toggle="dropdown"><i class="bi bi-hospital"></i>Clinic</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('admin.doctors.index') }}"><i class="bi bi-person-badge me-2"></i>Doctors &amp; schedules</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.services.index') }}"><i class="bi bi-tags me-2"></i>Services &amp; fees</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.articles.index') }}"><i class="bi bi-journal-text me-2"></i>Articles</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.ai.*', 'admin.faqs.*') ? 'active' : '' }}" href="#" data-bs-toggle="dropdown"><i class="bi bi-cpu"></i>AI &amp; chatbot</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('admin.ai.index') }}"><i class="bi bi-boxes me-2"></i>AI model versions</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.ai.performance') }}"><i class="bi bi-speedometer2 me-2"></i>AI performance</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('admin.faqs.index') }}"><i class="bi bi-chat-square-text me-2"></i>FAQ knowledge base</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.faqs.unanswered') }}"><i class="bi bi-question-diamond me-2"></i>Unanswered questions</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.audit', 'admin.backup') ? 'active' : '' }}" href="#" data-bs-toggle="dropdown"><i class="bi bi-gear"></i>System</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('admin.audit') }}"><i class="bi bi-list-check me-2"></i>Audit logs</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.backup') }}"><i class="bi bi-database-down me-2"></i>Backup &amp; restore</a></li>
                        </ul>
                    </li>
                @endif
            </ul>
            <ul class="navbar-nav align-items-lg-center gap-2 mt-2 mt-lg-0">
                <li class="nav-item d-none d-lg-block">
                    <button class="dc-icon-btn theme-toggle" type="button" data-theme-toggle title="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
                </li>
                @guest
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i>Log in</a></li>
                    <li class="nav-item"><a class="btn btn-gradient btn-sm px-3 py-2" href="{{ route('register') }}">Get started <i class="bi bi-arrow-right"></i></a></li>
                @else
                    @php($unread = $u->alerts()->whereNull('read_at')->count())
                    <li class="nav-item dropdown">
                        <a class="dc-icon-btn" href="#" data-bs-toggle="dropdown" title="Notifications">
                            <i class="bi bi-bell"></i>
                            @if($unread)<span class="dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dc-alerts p-0">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                <strong class="text-body-emphasis">Notifications</strong>
                                <form method="POST" action="{{ route('alerts.readAll') }}">@csrf<button class="btn btn-link btn-sm p-0">Mark all read</button></form>
                            </div>
                            <div class="p-1" style="max-height: 360px; overflow-y: auto">
                            @forelse($u->alerts()->take(6)->get() as $a)
                                <a class="dropdown-item small py-2 d-flex gap-2 {{ $a->read_at ? '' : 'fw-semibold' }}" href="{{ route('alerts.open', $a) }}">
                                    <span class="mt-1" style="width:8px;height:8px;border-radius:50%;flex:none;background:{{ $a->read_at ? 'transparent' : 'var(--dc-primary)' }}"></span>
                                    <span>{{ $a->title }}<br><span class="text-muted fw-normal">{{ \Illuminate\Support\Str::limit($a->message, 70) }}</span></span>
                                </a>
                            @empty
                                <div class="empty-state small"><i class="bi bi-bell-slash"></i>No notifications yet.</div>
                            @endforelse
                            </div>
                            <a class="dropdown-item text-center small border-top py-2 rounded-0" href="{{ route('alerts.index') }}">View all</a>
                        </div>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dc-user-btn" href="#" data-bs-toggle="dropdown">
                            <span class="dc-avatar {{ $avatarVariant }}">{{ $initials }}</span>
                            <span class="meta d-lg-none {{ count($links) > 5 ? '' : 'd-xxl-block' }}"><span class="d-block fw-bold text-body-emphasis">{{ \Illuminate\Support\Str::limit($u->name, 18) }}</span><small>{{ $u->role_label }}</small></span>
                            <i class="bi bi-chevron-down small opacity-50"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2 small text-muted">Signed in as<br><strong class="text-body-emphasis">{{ $u->email }}</strong></li>
                            <li><hr class="dropdown-divider"></li>
                            @if($u->hasRole('patient'))
                                <li><a class="dropdown-item" href="{{ route('patient.profile') }}"><i class="bi bi-person me-2"></i>My profile</a></li>
                                <li><a class="dropdown-item" href="{{ route('patient.chat.history') }}"><i class="bi bi-chat-left-dots me-2"></i>Chat history</a></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-globe2 me-2"></i>Public website</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button></form></li>
                        </ul>
                    </li>
                @endguest
            </ul>
        </div>
    </div>
</nav>

{{-- Flash messages as animated toasts --}}
<div class="dc-toasts" aria-live="polite">
    @foreach(['success' => 'bi-check2-circle', 'error' => 'bi-exclamation-triangle', 'status' => 'bi-info-circle'] as $type => $icon)
        @if(session($type))
            <div class="dc-toast {{ $type === 'status' ? 'info' : $type }}" role="alert">
                <span class="ic"><i class="bi {{ $icon }}"></i></span>
                <div class="body">{{ session($type) }}
                    @if($type === 'success' && session('print_url'))<br><a class="fw-bold" href="{{ session('print_url') }}" target="_blank"><i class="bi bi-printer"></i> Print</a>@endif
                </div>
                <button type="button" class="btn-close small" data-toast-close></button>
                <span class="bar"></span>
            </div>
        @endif
    @endforeach
</div>

@hasSection('hero')
    @yield('hero')
@endif

<main class="dc-main @yield('container', 'container-xl') py-4">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="dc-footer mt-5">
    @guest
    <div class="container-xl py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="dc-brand text-decoration-none mb-3 d-inline-flex" href="{{ route('home') }}"><span class="dc-logo"><i class="bi bi-shield-plus"></i></span><span>DermaCare <span class="dc-ai">AI</span></span></a>
                <p class="small mb-3">Specialist dermatology with online booking, teledermatology and AI-assisted skin lesion analysis, always reviewed by a dermatologist.</p>
                <a href="{{ route('find-doctor') }}" class="btn btn-soft btn-sm"><i class="bi bi-stars"></i> Find the right doctor</a>
            </div>
            <div class="col-6 col-lg-2"><h6>Explore</h6>
                <a href="{{ route('services') }}">Services</a><br><a href="{{ route('doctors') }}">Dermatologists</a><br><a href="{{ route('articles') }}">Skin-care articles</a></div>
            <div class="col-6 col-lg-2"><h6>Patients</h6>
                <a href="{{ route('register') }}">Create account</a><br><a href="{{ route('login') }}">Log in</a><br><a href="{{ route('find-doctor') }}">Smart doctor finder</a></div>
            <div class="col-lg-4"><h6>Good to know</h6>
                <p class="small mb-2"><i class="bi bi-shield-check text-success"></i> Your images and reports are private and only shared with your care team.</p>
                <p class="small mb-0"><i class="bi bi-cpu text-primary"></i> AI results are decision support only and are always reviewed by a dermatologist.</p></div>
        </div>
    </div>
    @endguest
    <div class="bottom">
        <div class="container-xl small d-flex flex-wrap justify-content-between gap-2 py-3">
            <span>&copy; {{ date('Y') }} DermaCare AI · Dermatology Hospital Management System</span>
            <span><i class="bi bi-info-circle"></i> AI results are decision support only and are always reviewed by a dermatologist.</span>
        </div>
    </div>
</footer>

<button id="to-top" type="button" title="Back to top"><i class="bi bi-arrow-up"></i></button>

{{-- Shared SVG gradient for match rings --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <linearGradient id="dcGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0d9488"/><stop offset="55%" stop-color="#0ea5e9"/><stop offset="100%" stop-color="#6366f1"/></linearGradient>
</defs></svg>

@if(!$u || $u->hasRole('patient'))
    @include('partials.chatbot')
@endif

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>$.ajaxSetup({headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}});</script>
<script src="{{ asset('js/app.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
