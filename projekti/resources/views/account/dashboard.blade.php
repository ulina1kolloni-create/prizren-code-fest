@extends('layouts.app')

@section('title', __('app.ui.lawyer_dashboard') . ' — ' . __('app.brand'))

@section('content')
@php
    $profileAssistantFields = $profile?->only(['biography', 'specialization_description', 'services', 'summary']) ?? [];
    $profileAssistantCopy = [
        'consentRequired' => __('app.profile_assistant.consent_required'),
        'missing' => __('app.profile_assistant.missing'),
        'noMissing' => __('app.profile_assistant.no_missing'),
        'suggestions' => __('app.profile_assistant.suggestions'),
        'empty' => __('app.profile_assistant.empty'),
        'original' => __('app.profile_assistant.original'),
        'improved' => __('app.profile_assistant.improved'),
        'reason' => __('app.profile_assistant.reason'),
        'accept' => __('app.profile_assistant.accept'),
        'reject' => __('app.profile_assistant.reject'),
        'nothingApproved' => __('app.profile_assistant.nothing_approved'),
        'fieldNames' => [
            'biography' => __('app.profile_assistant.biography'),
            'specialization_description' => __('app.profile_assistant.specialization_description'),
            'services' => __('app.profile_assistant.services'),
            'summary' => __('app.profile_assistant.summary'),
        ],
    ];
@endphp
<section class="page-hero compact-page-hero"><div class="container"><p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p><h1>{{ __('app.ui.welcome_name', ['name' => auth()->user()->name]) }}<em>.</em></h1><p>{{ __('app.ui.lawyer_workspace_intro') }}</p></div></section>
<section class="section"><div class="container account-dashboard" data-profile-assistant
    data-analyze-url="{{ route('lawyer.profile-assistant.analyze') }}"
    data-write-url="{{ route('lawyer.profile-assistant.write') }}"
    data-save-url="{{ route('lawyer.profile-assistant.save') }}">
    <div class="lawyer-workspace-stats">
        <a class="lawyer-workspace-stat" href="{{ route('lawyer.appointments') }}"><span>{{ __('app.lawyer_nav.appointments') }}</span><strong>{{ $requests->count() }}</strong></a>
        <a class="lawyer-workspace-stat" href="#saved-clients"><span>{{ __('app.ui.saved_by_clients') }}</span><strong>{{ $savedByClientsCount }}</strong></a>
        <a class="lawyer-workspace-stat" href="{{ route('lawyer.profile.edit') }}"><span>{{ __('app.ui.public_profile') }}</span><strong>{{ $profile ? __('app.ui.profile_ready') : __('app.ui.profile_action_needed') }}</strong></a>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.ui.public_profile') }}</p><h2>{{ $profile?->name ?? __('app.ui.profile_not_setup') }}</h2></div><a class="button button-dark" href="{{ route('lawyer.profile.edit') }}">{{ $profile ? __('app.ui.edit_profile') : __('app.ui.create_profile') }} <span aria-hidden="true">→</span></a></div>
        @if ($profile)
            <p>{{ __('app.specialties.' . Illuminate\Support\Str::slug($profile->specialization)) }} · {{ $profile->city }} · {{ __('app.ui.profile_years', ['years' => $profile->years_experience]) }}</p>
            <p class="profile-review-note">{{ __('app.ui.profile_status') }}: {{ $profile->verified_at ? __('app.ui.credentials_reviewed') : __('app.ui.not_verified') }}. {{ __('app.ui.verified_warning') }}</p>
            <a class="text-link" href="{{ route('lawyers.show', $profile) }}">{{ __('app.ui.view_public_profile') }} ↗</a>
        @else
            <p>{{ __('app.ui.create_discoverable_profile') }}</p>
        @endif
    </div>
    <script type="application/json" data-profile-copy>@json($profileAssistantCopy, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
    <section class="dashboard-card profile-assistant profile-review-assistant" data-profile-assistant-panel="review">
            <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.profile_assistant.title') }}</p><h2>{{ __('app.profile_assistant.score') }}</h2></div></div>
            <p>{{ __('app.profile_assistant.intro') }}</p>
            @if ($profile)
                <div class="profile-score-layout">
                    <div class="profile-score-ring" style="--profile-score: {{ $profileScore['score'] }}%" role="img" aria-label="{{ __('app.profile_assistant.score') }}: {{ $profileScore['score'] }}%">
                        <strong>{{ $profileScore['score'] }}<small>%</small></strong>
                    </div>
                    <div class="profile-score-breakdown">
                        @foreach ($profileScore['sections'] as $section)
                            <div class="profile-score-row">
                                <span>{{ $section['label'] }}</span><strong>{{ $section['score'] }}/{{ $section['max'] }}</strong>
                                <span class="profile-score-track" role="progressbar" aria-label="{{ $section['label'] }}" aria-valuenow="{{ $section['percent'] }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $section['percent'] }}%"></span></span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <p class="profile-assistant-note">{{ __('app.profile_assistant.score_note') }}</p>
                <label class="profile-assistant-consent"><input type="checkbox" data-profile-consent> <span>{{ __('app.profile_assistant.review_consent') }}</span></label>
                <form class="profile-assistant-action" data-profile-analyze-form>
                    <button class="button button-gold" type="submit" data-profile-analyze>{{ __('app.profile_assistant.analyze') }}</button>
                    <span class="case-loading" hidden data-profile-analyzing role="status"><i class="document-spinner" aria-hidden="true"></i>{{ __('app.profile_assistant.analyzing') }}</span>
                </form>
                <div class="profile-assistant-results" data-profile-analysis hidden>
                    <section><h3>{{ __('app.profile_assistant.missing') }}</h3><ul data-profile-missing></ul></section>
                    <section><h3>{{ __('app.profile_assistant.suggestions') }}</h3><div class="profile-suggestion-list" data-profile-suggestions></div></section>
                </div>
                <div class="profile-assistant-save">
                    <p>{{ __('app.profile_assistant.review_save_note') }}</p>
                    <button class="button button-dark" type="button" data-profile-save>{{ __('app.profile_assistant.review_save') }}</button>
                    <span class="case-loading" hidden data-profile-saving role="status"><i class="document-spinner" aria-hidden="true"></i>{{ __('app.profile_assistant.saving') }}</span>
                </div>
                <script type="application/json" data-profile-fields>@json($profileAssistantFields, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
            @else
                <p>{{ __('app.profile_assistant.create_first') }}</p>
                <a class="button button-dark" href="{{ route('lawyer.profile.edit') }}">{{ __('app.ui.create_profile') }}</a>
            @endif
            <p class="profile-assistant-error" hidden data-profile-error role="alert"></p>
    </section>
    <div class="dashboard-card" id="consultation-requests"><div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.ui.inbox') }}</p><h2>{{ __('app.ui.consultation_requests') }}</h2></div><a class="text-link" href="{{ route('lawyer.appointments') }}">{{ __('app.ui.view_all') }} →</a></div>
        @forelse ($requests as $consultation)
            <article class="consultation-item"><div><strong>{{ $consultation->user->name }}</strong><span>{{ $consultation->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }} · {{ __('app.consultation_status.' . $consultation->status) }}</span></div><p>{{ $consultation->message }}</p><a href="{{ route('lawyer.cases.show', $consultation) }}">{{ __('app.case_assistant.open_case') }} ↗</a></article>
        @empty
            <p>{{ __('app.ui.no_requests') }}</p>
        @endforelse
    </div>
    <div class="dashboard-card" id="saved-clients">
        <div class="dashboard-card-heading">
            <div><p class="eyebrow">{{ __('app.ui.client_interest') }}</p><h2>{{ __('app.ui.saved_by_clients') }}</h2></div>
            <span class="request-count">{{ $savedByClientsCount }}</span>
        </div>
        <p>{{ __('app.ui.saved_by_clients_description') }}</p>
    </div>
    @if ($profile)
        <section class="dashboard-card profile-assistant profile-writing-assistant" data-profile-assistant-panel="writing">
            <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.profile_assistant.writing') }}</p><h2>{{ __('app.profile_assistant.writing_heading') }}</h2></div></div>
            <p>{{ __('app.profile_assistant.writing_intro') }}</p>
            <label class="profile-assistant-consent"><input type="checkbox" data-profile-consent> <span>{{ __('app.profile_assistant.writing_consent') }}</span></label>
            <form class="profile-writing-form" data-profile-write-form>
                <div class="form-two-columns">
                    <div><label class="field-label" for="profile-assistant-field">{{ __('app.profile_assistant.field') }}</label>
                        <select class="form-control" id="profile-assistant-field" name="field" data-profile-field>
                            @foreach (['biography', 'specialization_description', 'services', 'summary'] as $field)
                                <option value="{{ $field }}">{{ __('app.profile_assistant.'.$field) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="field-label" for="profile-assistant-style">{{ __('app.profile_assistant.style') }}</label>
                        <select class="form-control" id="profile-assistant-style" name="style">
                            @foreach (['formal', 'approachable', 'modern'] as $style)
                                <option value="{{ $style }}">{{ __('app.profile_assistant.'.$style) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label class="field-label" for="profile-assistant-draft">{{ __('app.profile_assistant.draft') }}</label>
                <textarea class="form-control" id="profile-assistant-draft" name="draft" rows="5" data-profile-draft>{{ $profile->biography }}</textarea>
                <div class="profile-assistant-action">
                    <button class="button button-dark" type="submit" data-profile-write>{{ __('app.profile_assistant.generate') }}</button>
                    <span class="case-loading" hidden data-profile-writing role="status"><i class="document-spinner" aria-hidden="true"></i>{{ __('app.profile_assistant.generating') }}</span>
                </div>
            </form>
            <div class="profile-assistant-results" data-profile-write-results hidden>
                <section><h3>{{ __('app.profile_assistant.writing_result') }}</h3><div class="profile-suggestion-list" data-profile-write-suggestions></div></section>
            </div>
            <div class="profile-assistant-save">
                <p>{{ __('app.profile_assistant.writing_save_note') }}</p>
                <button class="button button-dark" type="button" data-profile-save>{{ __('app.profile_assistant.writing_save') }}</button>
                <span class="case-loading" hidden data-profile-saving role="status"><i class="document-spinner" aria-hidden="true"></i>{{ __('app.profile_assistant.saving') }}</span>
            </div>
            <p class="profile-assistant-error" hidden data-profile-error role="alert"></p>
        </section>
    @endif
</div></section>
@endsection
