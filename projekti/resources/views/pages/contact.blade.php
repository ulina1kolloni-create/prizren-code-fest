@extends('layouts.app')

@section('title', __('app.contact.page_title') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.ui.contact_eyebrow') }}</p>
        <h1>{{ __('app.ui.counsel_team') }}<em>.</em></h1>
        <p>{{ __('app.ui.contact_intro') }}</p>
    </div>
</section>

<section class="section">
    <div class="container contact-grid">
        <aside class="contact-card contact-details">
            <p class="eyebrow">{{ __('app.contact.get_in_touch') }}</p>
            <h2>{{ __('app.ui.here_to_help') }}</h2>
            <ul>
                <li><strong>{{ __('app.contact.support') }}</strong><span>{{ __('app.ui.contact_support') }}</span></li>
                <li><strong>{{ __('app.contact.response_time') }}</strong><span>{{ __('app.ui.contact_storage_notice') }}</span></li>
            </ul>
        </aside>

        <div class="contact-card">
            @php
                $statusMessage = session('status');
            @endphp
            @if (is_string($statusMessage) || is_numeric($statusMessage))
                <div class="flash-message" role="status">{{ $statusMessage }}</div>
            @endif

            @if ($errors->any())
                <div class="flash-message flash-message-error" role="alert">
                    <strong>{{ __('app.ui.contact_form_error') }}</strong>
                </div>
            @endif

            <form class="contact-form" action="{{ route('contact.store') }}" method="POST">
                @csrf
                <div class="form-two-columns">
                    <div>
                        <label class="field-label" for="contact-name">{{ __('app.contact.your_name') }}</label>
                        <input class="form-control" id="contact-name" name="name" type="text" value="{{ old('name') }}" placeholder="{{ __('app.contact.your_name') }}" required>
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="contact-email">{{ __('app.contact.email_address') }}</label>
                        <input class="form-control" id="contact-email" name="email" type="email" value="{{ old('email') }}" placeholder="jane@example.com" required>
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <label class="field-label" for="contact-subject">{{ __('app.contact.subject') }}</label>
                <input class="form-control" id="contact-subject" name="subject" type="text" value="{{ old('subject') }}" placeholder="{{ __('app.ui.contact_subject_placeholder') }}" required>
                @error('subject') <p class="field-error">{{ $message }}</p> @enderror

                <label class="field-label" for="contact-message">{{ __('app.contact.message') }}</label>
                <textarea class="form-control textarea-control" id="contact-message" name="message" placeholder="{{ __('app.ui.contact_message_placeholder') }}" required>{{ old('message') }}</textarea>
                @error('message') <p class="field-error">{{ $message }}</p> @enderror

                <button class="button button-gold" type="submit">{{ __('app.contact.send_message') }} <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </div>
</section>
@endsection
