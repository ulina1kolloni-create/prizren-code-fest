@extends('layouts.app')

@section('title', __('app.auth.join_counsel') . ' — ' . __('app.brand'))

@section('content')
<section class="role-selection-section">
    <div class="container role-selection-container">
        <p class="eyebrow">{{ __('app.auth.join_counsel') }}</p>
        <h1>{{ __('app.auth.how_use') }}</h1>
        <p class="role-selection-intro">{{ __('app.ui.role_selection_intro') }}</p>
        <div class="role-card-grid">
            <a class="account-role-card" href="{{ route('register', 'client') }}">
                <span class="role-card-number">01</span><span class="role-card-icon" aria-hidden="true">↗</span>
                <h2>{{ __('app.auth.client_account') }}</h2><p>{{ __('app.ui.role_client_copy') }}</p>
                <span class="role-card-link">{{ __('app.auth.continue_client') }} <span aria-hidden="true">→</span></span>
            </a>
            <a class="account-role-card" href="{{ route('register', 'lawyer') }}">
                <span class="role-card-number">02</span><span class="role-card-icon" aria-hidden="true">§</span>
                <h2>{{ __('app.auth.lawyer_account') }}</h2><p>{{ __('app.ui.role_lawyer_copy') }}</p>
                <span class="role-card-link">{{ __('app.auth.join_lawyer') }} <span aria-hidden="true">→</span></span>
            </a>
        </div>
        <p class="auth-switch">{{ __('app.ui.role_already_account') }} <a href="{{ route('login') }}">{{ __('app.log_in') }}</a></p>
    </div>
</section>
@endsection
