@extends('layouts.app')

@section('title', __('app.client_nav.messages') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ auth()->user()->role === 'lawyer' ? route('lawyer.messages') : route('client.messages') }}">← {{ __('app.ui.back_to_messages') }}</a><p class="eyebrow">{{ __('app.ui.conversation') }}</p><h1>{{ auth()->user()->role === 'lawyer' ? $consultationRequest->user->name : $consultationRequest->lawyer->name }}<em>.</em></h1><p>{{ __('app.ui.conversation_intro') }}</p></div></section>
<section class="section"><div class="container narrow-container conversation-layout">
    <div class="conversation-meta">
        <span>{{ __('app.consultation_status.' . $consultationRequest->status) }}</span>
        @if ($consultationRequest->appointment_at)
            <span>{{ __('app.ui.preferred_appointment_time') }}: {{ $consultationRequest->appointment_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</span>
        @endif
    </div>
    <div class="conversation-thread">
        <article class="message-bubble {{ auth()->id() === $consultationRequest->user_id ? 'message-own' : '' }}">
            <div><strong>{{ $consultationRequest->user->name }}</strong><span>{{ __('app.ui.original_request') }} · {{ $consultationRequest->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</span></div>
            <p>{{ $consultationRequest->message }}</p>
        </article>
        @foreach ($messages as $message)
            <article class="message-bubble {{ $message->sender_id === auth()->id() ? 'message-own' : '' }}">
                <div><strong>{{ $message->sender->name }}</strong><span>{{ $message->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</span></div>
                <p>{{ $message->body }}</p>
            </article>
        @endforeach
    </div>
    <form class="form-card wide-form" method="POST" action="{{ route('consultations.messages.store', $consultationRequest) }}">
        @csrf
        <label class="field-label" for="body">{{ __('app.ui.write_message') }}</label>
        <textarea class="form-control textarea-control" id="body" name="body" rows="4" maxlength="5000" required>{{ old('body') }}</textarea>
        @error('body')<p class="field-error">{{ $message }}</p>@enderror
        <p class="form-footnote">{{ __('app.ui.sensitive_details_warning') }}</p>
        <button class="button button-dark" type="submit">{{ __('app.ui.send_message') }} <span aria-hidden="true">→</span></button>
    </form>
</div></section>
@endsection
