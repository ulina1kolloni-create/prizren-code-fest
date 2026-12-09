<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('admin.layout.title')) · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <span class="admin-brand-mark">C</span>
                <span><strong>Counsel</strong><small>{{ __('admin.layout.platform_admin') }}</small></span>
            </a>
            <div class="admin-profile">
                <span class="admin-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span><strong>{{ auth()->user()->name }}</strong>                <small>{{ __('admin.statuses.'.auth()->user()->role) }}</small></span>
            </div>
            @php($canSee = fn (string $permission) => auth()->user()->hasAdminPermission($permission))
            <nav class="admin-nav" aria-label="{{ __('admin.layout.navigation') }}">
                @if ($canSee('dashboard'))
                    <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])><span>◫</span>{{ __('admin.layout.overview') }}</a>
                @endif
                @if ($canSee('lawyers'))
                    <a href="{{ route('admin.lawyers.index') }}" @class(['is-active' => request()->routeIs('admin.lawyers.*')])><span>♙</span>{{ __('admin.layout.lawyers') }}</a>
                @endif
                @if ($canSee('clients'))
                    <a href="{{ route('admin.clients.index') }}" @class(['is-active' => request()->routeIs('admin.clients.*')])><span>♧</span>{{ __('admin.layout.clients') }}</a>
                @endif
                @if ($canSee('appointments'))
                    <a href="{{ route('admin.appointments.index') }}" @class(['is-active' => request()->routeIs('admin.appointments.*')])><span>▣</span>{{ __('admin.layout.appointments') }}</a>
                @endif
                @if ($canSee('verifications'))
                    <a href="{{ route('admin.verifications.index') }}" @class(['is-active' => request()->routeIs('admin.verifications.*')])><span>✓</span>{{ __('admin.layout.verification_center') }}</a>
                @endif
                @if ($canSee('specializations'))
                    <a href="{{ route('admin.specializations.index') }}" @class(['is-active' => request()->routeIs('admin.specializations.*')])><span>⌘</span>{{ __('admin.layout.specializations') }}</a>
                @endif
                @if ($canSee('administrators'))
                    <a href="{{ route('admin.administrators.index') }}" @class(['is-active' => request()->routeIs('admin.administrators.*')])><span>♙</span>{{ __('admin.layout.administrators') }}</a>
                @endif
                @if ($canSee('reports'))
                    <a href="{{ route('admin.activity.index') }}" @class(['is-active' => request()->routeIs('admin.activity.*')])><span>≡</span>{{ __('admin.layout.audit_reports') }}</a>
                @endif
                @if (in_array(auth()->user()->role, ['super_admin', 'admin', 'moderator'], true))
                    <a href="{{ route('admin.notifications.index') }}" @class(['is-active' => request()->routeIs('admin.notifications.*')])><span>♧</span>{{ __('admin.layout.notifications') }} @if(auth()->user()->adminNotifications()->unread()->count())<b class="admin-nav-badge">{{ auth()->user()->adminNotifications()->unread()->count() }}</b>@endif</a>
                @endif
            </nav>
            <div class="admin-sidebar-bottom">
                <a href="{{ route('home') }}">{{ __('admin.layout.view_public_site') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('admin.layout.sign_out') }} <span>↗</span></button></form>
            </div>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <button class="admin-menu-toggle" type="button" aria-label="{{ __('admin.layout.toggle_navigation') }}" aria-expanded="false" aria-controls="admin-sidebar" data-admin-menu-toggle>☰</button>
                <div><span class="admin-breadcrumb">{{ __('admin.layout.platform_management') }}</span><h1>@yield('heading', __('admin.layout.overview'))</h1></div>
                <div class="admin-topbar-right"><span class="admin-live-dot"></span><span>{{ __('admin.layout.live_data') }}</span>
                    <form method="POST" action="{{ route('language.switch') }}" class="admin-language-switcher">
                        @csrf
                        <label class="sr-only" for="admin-locale-switch">{{ __('admin.layout.language') }}</label>
                        <select id="admin-locale-switch" name="locale" aria-label="{{ __('admin.layout.language') }}" onchange="this.form.submit()">
                            <option value="sq" @selected(app()->getLocale() === 'sq')>{{ __('app.ui.language_albanian') }}</option>
                            <option value="en" @selected(app()->getLocale() === 'en')>{{ __('app.ui.language_english') }}</option>
                        </select>
                    </form>
                    <a class="admin-bell-link" href="{{ route('admin.notifications.index') }}" aria-label="{{ __('admin.layout.notifications') }}">♧ @if(auth()->user()->adminNotifications()->unread()->count())<b>{{ auth()->user()->adminNotifications()->unread()->count() }}</b>@endif</a>
                    <form method="POST" action="{{ route('logout') }}" class="admin-topbar-signout">
                        @csrf
                        <button type="submit">{{ __('admin.layout.sign_out') }}</button>
                    </form>
                    <time datetime="{{ now()->toIso8601String() }}">{{ now()->locale(app()->getLocale())->translatedFormat('D, j M') }}</time></div>
            </header>
            @if (session('status'))
                <div class="admin-flash admin-flash-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="admin-flash admin-flash-error" role="alert">
                    <strong>{{ __('admin.labels.please_check_form') }}</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="admin-content">@yield('content')</div>
        </main>
    </div>
</body>
</html>
