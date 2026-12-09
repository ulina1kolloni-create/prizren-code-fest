@extends('layouts.app')

@section('title', __('app.ui.request_consultation') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyers.show', $lawyer) }}">← {{ __('app.ui.back_to_profile', ['name' => $lawyer->name]) }}</a><p class="eyebrow">{{ __('app.ui.request_private_step') }}</p><h1>{{ __('app.ui.request_consultation') }}<em>.</em></h1><p>{{ __('app.ui.request_message_shared', ['name' => $lawyer->name]) }}</p><p>{{ __('app.ui.booking_confirmation_explainer') }}</p></div></section>
<section class="section"><div class="container narrow-container"><form class="form-card wide-form" method="POST" action="{{ route('consultations.store', $lawyer) }}">@csrf
    <div class="request-lawyer-summary"><img src="{{ $lawyer->photo_url ?: 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=240&q=80' }}" alt="{{ __('app.ui.portrait_of', ['name' => $lawyer->name]) }}"><div><span class="lawyer-specialty">{{ __('app.specialties.' . Illuminate\Support\Str::slug($lawyer->specialization)) }}</span><strong>{{ $lawyer->name }}</strong><span>{{ $lawyer->city }}</span></div></div>
    <label class="field-label" for="appointment_at">{{ __('app.ui.preferred_appointment_time') }}</label><input class="form-control" id="appointment_at" name="appointment_at" type="datetime-local" min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" value="{{ old('appointment_at') }}" required>@error('appointment_at')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="message">{{ __('app.ui.tell_lawyer') }}</label><textarea class="form-control textarea-control" id="message" name="message" rows="7" minlength="20" maxlength="5000" required>{{ old('message') }}</textarea>@error('message')<p class="field-error">{{ $message }}</p>@enderror
    <p class="form-footnote">{{ __('app.ui.sensitive_details_warning') }} {{ __('app.ui.booking_confirmation_explainer') }}</p>
    <button class="button button-dark" type="submit">{{ __('app.ui.send_consultation_request') }} <span aria-hidden="true">→</span></button>
</form></div></section>
@endsection
