@extends('layouts.app')

@section('title', $mode === 'login' ? __('app.log_in') . ' — ' . __('app.brand') : __('app.sign_up') . ' — ' . __('app.brand'))

@section('content')
<section class="auth-section"><div class="auth-aside"><p class="eyebrow eyebrow-light">{{ __('app.ui.simple_next_step') }}</p><h1>{{ $mode === 'login' ? __('app.auth.welcome_back') : __('app.auth.find_way_forward') }}</h1><p>{{ $mode === 'login' ? __('app.ui.login_intro') : __('app.ui.register_intro') }}</p><div class="auth-aside-note"><span>“</span><p>{{ __('app.ui.clear_information_quote') }}</p></div></div>
    <div class="auth-form-wrap"><form class="form-card" method="POST" action="{{ $mode === 'login' ? route('login.store') : route('register.store') }}">@csrf
        <p class="eyebrow">{{ $mode === 'login' ? __('app.ui.your_account') : __('app.ui.get_started') }}</p><h2>{{ $mode === 'login' ? __('app.ui.login_title') : __('app.ui.register_title') }}</h2>
        @if ($mode === 'register')
            <input type="hidden" name="role" value="{{ $role }}">
            <p class="selected-role">{{ __('app.ui.creating_account', ['role' => $role === 'lawyer' ? __('app.auth.lawyer') : __('app.auth.client')]) }} · <a href="{{ route('register') }}">{{ __('app.ui.change_account_type') }}</a></p>
            <label class="field-label" for="name">{{ __('app.ui.full_name') }}</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>@error('name')<p class="field-error">{{ $message }}</p>@enderror
        @endif
        @if ($mode === 'login')
            @if ($role === 'administrator')
                <input type="hidden" name="role" value="administrator">
                <p class="selected-role">{{ __('app.ui.administrator_sign_in') }} · <a href="{{ route('login') }}">{{ __('app.ui.client_or_lawyer_sign_in') }}</a></p>
            @else
                <fieldset class="role-choice"><legend>{{ __('app.auth.account_type') }}</legend><label><input type="radio" name="role" value="client" @checked(old('role', $role) === 'client')><span>{{ __('app.auth.client') }}</span></label><label><input type="radio" name="role" value="lawyer" @checked(old('role', $role) === 'lawyer')><span>{{ __('app.auth.lawyer') }}</span></label></fieldset>
            @endif
        @endif
        <label class="field-label" for="email">{{ __('app.contact.email_address') }}</label><input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<p class="field-error">{{ $message }}</p>@enderror
        <label class="field-label" for="password">{{ __('app.auth.password') }}</label><input class="form-control" id="password" type="password" name="password" autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}" required>@error('password')<p class="field-error">{{ $message }}</p>@enderror
        @if ($mode === 'register')<label class="field-label" for="password_confirmation">{{ __('app.ui.confirm_password') }}</label><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>@endif
        @if ($mode === 'login')<label class="remember-option"><input type="checkbox" name="remember"> {{ __('app.ui.remember_me') }}</label>@endif
        <button class="button button-dark button-wide" type="submit">{{ $mode === 'login' ? __('app.log_in') : __('app.sign_up') }} <span aria-hidden="true">→</span></button>
        @if ($mode === 'register' && $role === 'lawyer')<p class="form-footnote">{{ __('app.ui.lawyer_profile_note') }}</p>@endif
        <p class="auth-switch">@if ($mode === 'login'){{ __('app.ui.new_to_counsel') }} <a href="{{ route('register') }}">{{ __('app.ui.create_account') }}</a>. @if ($role !== 'administrator')<a href="{{ route('admin.login') }}">{{ __('app.ui.administrator_sign_in') }}</a>@endif @else {{ __('app.ui.already_account') }} <a href="{{ route('login', $role) }}">{{ __('app.log_in') }}</a>@endif</p>
    </form></div>
</section>
@endsection
