<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', __('app.page_home.description'))">
    <title>@yield('title', __('app.brand') . ' — ' . __('app.find_lawyer'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <header class="site-header">
        <div class="container nav-wrap @auth @if (auth()->user()->role === 'lawyer') nav-wrap-lawyer @else nav-wrap-client @endif @endauth">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ __('app.ui.brand_home') }}">
                <span class="brand-mark" aria-hidden="true">C</span>
                <span>{{ __('app.brand') }}<span class="brand-period">.</span></span>
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="{{ __('app.navigation.open_menu') }}" data-open-menu-label="{{ __('app.navigation.open_menu') }}" data-close-menu-label="{{ __('app.navigation.close_menu') }}">
                <span></span><span></span>
            </button>
            <nav class="primary-nav @auth @if (auth()->user()->role === 'lawyer') primary-nav-lawyer @else primary-nav-client @endif @endauth" id="primary-nav" aria-label="{{ __('app.navigation.main') }}">
                @auth
                    @if (auth()->user()->role === 'lawyer')
                        <a href="{{ route('lawyer.dashboard') }}">{{ __('app.lawyer_nav.dashboard') }}</a>
                        <a href="{{ route('lawyer.cases.index') }}">{{ __('app.case_assistant.title') }}</a>
                        <a href="{{ route('lawyer.profile.edit') }}">{{ __('app.lawyer_nav.profile') }}</a>
                        <a href="{{ route('lawyer.appointments') }}">{{ __('app.lawyer_nav.appointments') }}</a>
                        <a href="{{ route('lawyer.clients') }}">{{ __('app.lawyer_nav.clients') }}</a>
                        <a href="{{ route('lawyer.messages') }}">{{ __('app.lawyer_nav.messages') }}</a>
                        <a href="{{ route('lawyer.reviews') }}">{{ __('app.lawyer_nav.reviews') }}</a>
                        <a href="{{ route('lawyer.settings') }}">{{ __('app.lawyer_nav.settings') }}</a>
                        <form method="POST" action="{{ route('logout') }}" class="lawyer-nav-logout">@csrf<button type="submit">{{ __('app.log_out') }}</button></form>
                    @else
                        <a href="{{ route('home') }}">{{ __('app.home') }}</a>
                        <a href="{{ route('lawyers.index') }}">{{ __('app.find_lawyer') }}</a>
                        <a href="{{ route('client.dashboard') }}">{{ __('app.dashboard') }}</a>
                        <a href="{{ route('lawyers.saved') }}">{{ __('app.saved_lawyers') }}</a>
                        <a href="{{ route('client.messages') }}">{{ __('app.client_nav.messages') }}</a>
                        <a href="{{ route('questionnaire') }}">{{ __('app.questionnaire.title') }}</a>
                        <a href="{{ route('document-analyzer') }}">{{ __('app.document_analyzer.title') }}</a>
                        <form method="POST" action="{{ route('logout') }}" class="client-nav-logout">@csrf<button type="submit">{{ __('app.log_out') }}</button></form>
                    @endif
                @else
                    <a href="{{ route('home') }}">{{ __('app.home') }}</a>
                @endauth
                @guest
                    <a href="{{ route('specializations') }}">{{ __('app.specializations') }}</a>
                    <a href="{{ route('about') }}">{{ __('app.about') }}</a>
                    <a href="{{ route('contact') }}">{{ __('app.contact.page_title') }}</a>
                @endguest
            </nav>
            <div class="nav-actions">
                <form method="POST" action="{{ route('language.switch') }}" class="language-switcher-form">
                    @csrf
                    <label class="sr-only" for="locale-switch">{{ __('app.language') }}</label>
                    <select id="locale-switch" name="locale" aria-label="{{ __('app.language') }}" onchange="this.form.submit()">
                        <option value="sq" @selected(app()->getLocale() === 'sq')>{{ __('app.ui.language_albanian') }}</option>
                        <option value="en" @selected(app()->getLocale() === 'en')>{{ __('app.ui.language_english') }}</option>
                    </select>
                </form>
                @auth
                    @if (auth()->user()->role === 'lawyer')
                        <span class="nav-login">{{ auth()->user()->name }}</span>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-small button-outline" type="submit">{{ __('app.log_out') }}</button></form>
                @else
                    <a class="nav-login" href="{{ route('login') }}">{{ __('app.log_in') }}</a>
                    <a class="button button-small" href="{{ route('register') }}">{{ __('app.sign_up') }}</a>
                @endauth
            </div>
        </div>
    </header>

    @php
        $statusMessage = session('status');
    @endphp
    @if (is_string($statusMessage) || is_numeric($statusMessage))
        <div class="container"><div class="flash-message" role="status">{{ $statusMessage }}</div></div>
    @endif

    <main>@yield('content')</main>

    @auth
        @if (auth()->user()->role === 'client')
            @include('partials.ai-chat')
        @endif
    @else
        @if (request()->routeIs('home'))
            @include('partials.ai-chat')
        @endif
    @endauth

    <footer class="site-footer" id="contact">
        <div class="container footer-top">
            <div class="footer-brand">
                <a class="brand brand-light" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true">C</span><span>{{ __('app.brand') }}<span class="brand-period">.</span></span></a>
                <p>{{ __('app.page_home.legal_support_made_easier') }}</p>
            </div>
            <div class="footer-column">
                <h2>{{ __('app.navigation.explore') }}</h2>
                <a href="{{ route('specializations') }}">{{ __('app.specializations') }}</a>
                @auth
                    @if (auth()->user()->role === 'lawyer')
                        <a href="{{ route('lawyer.appointments') }}">{{ __('app.lawyer_nav.appointments') }}</a>
                        <a href="{{ route('lawyer.clients') }}">{{ __('app.lawyer_nav.clients') }}</a>
                        <a href="{{ route('lawyer.messages') }}">{{ __('app.lawyer_nav.messages') }}</a>
                        <a href="{{ route('lawyer.reviews') }}">{{ __('app.lawyer_nav.reviews') }}</a>
                        <a href="{{ route('lawyer.settings') }}">{{ __('app.lawyer_nav.settings') }}</a>
                    @else
                        <a href="{{ route('lawyers.index') }}">{{ __('app.find_lawyer') }}</a>
                        <a href="{{ route('client.dashboard') }}">{{ __('app.dashboard') }}</a>
                        <a href="{{ route('lawyers.saved') }}">{{ __('app.saved_lawyers') }}</a>
                        <a href="{{ route('client.messages') }}">{{ __('app.client_nav.messages') }}</a>
                        <a href="{{ route('document-analyzer') }}">{{ __('app.document_analyzer.title') }}</a>
                        <a href="{{ route('questionnaire') }}">{{ __('app.questionnaire.title') }}</a>
                    @endif
                @endauth
            </div>
            <div class="footer-column">
                <h2>{{ __('app.navigation.company') }}</h2>
                <a href="{{ route('about') }}">{{ __('app.about') }}</a>
                <a href="{{ route('contact') }}">{{ __('app.contact.page_title') }}</a>
            </div>
            <div class="footer-column">
                <h2>{{ __('app.ui.your_account') }}</h2>
                @auth
                    @if (auth()->user()->role === 'lawyer')
                        <a href="{{ route('lawyer.dashboard') }}">{{ __('app.lawyer_nav.dashboard') }}</a>
                        <a href="{{ route('lawyer.profile.edit') }}">{{ __('app.lawyer_nav.profile') }}</a>
                    @else
                        <a href="{{ route('home') }}">{{ __('app.home') }}</a>
                    @endif
                @else
                    <a href="{{ route('home') }}">{{ __('app.home') }}</a>
                @endauth
                @auth
                    @if (auth()->user()->role === 'lawyer')
                        <a href="{{ route('lawyer.profile.edit') }}">{{ __('app.profile') }}</a>
                    @else
                        <a href="{{ route('client.dashboard') }}">{{ __('app.dashboard') }}</a>
                        <a href="{{ route('lawyers.saved') }}">{{ __('app.saved_lawyers') }}</a>
                        <a href="{{ route('client.messages') }}">{{ __('app.client_nav.messages') }}</a>
                    @endif
                @else
                    <a href="{{ route('login') }}">{{ __('app.log_in') }}</a>
                    <a href="{{ route('register') }}">{{ __('app.sign_up') }}</a>
                @endauth
            </div>
        </div>
        <div class="container footer-bottom">
            <span>© {{ date('Y') }} {{ __('app.brand') }}. {{ __('app.legal_support') }}.</span>
            <p id="disclaimer">{{ __('app.footer.disclaimer') }}</p>
        </div>
    </footer>
</body>
</html>
