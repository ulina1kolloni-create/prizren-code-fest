@extends('layouts.app')

@section('title', __('app.lawyer_nav.settings') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p><h1>{{ __('app.lawyer_nav.settings') }}<em>.</em></h1><p>{{ __('app.ui.settings_intro') }}</p></div></section>
<section class="section"><div class="container narrow-container"><form class="form-card wide-form" method="POST" action="{{ route('lawyer.settings.update') }}">@csrf @method('PUT')
    <h2>{{ __('app.ui.account_details') }}</h2>
    <label class="field-label" for="name">{{ __('app.ui.account_name') }}</label><input class="form-control" id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required>@error('name')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="email">{{ __('app.ui.email_address') }}</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required>@error('email')<p class="field-error">{{ $message }}</p>@enderror
    <h2>{{ __('app.ui.change_password') }}</h2>
    <p class="form-footnote">{{ __('app.ui.password_change_optional') }}</p>
    <label class="field-label" for="current_password">{{ __('app.ui.current_password') }}</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password">@error('current_password')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="new_password">{{ __('app.ui.new_password') }}</label><input class="form-control" id="new_password" name="new_password" type="password" autocomplete="new-password">@error('new_password')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="new_password_confirmation">{{ __('app.ui.confirm_new_password') }}</label><input class="form-control" id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password">
    <button class="button button-dark" type="submit">{{ __('app.ui.save_settings') }} <span aria-hidden="true">→</span></button>
</form></div></section>
@endsection
