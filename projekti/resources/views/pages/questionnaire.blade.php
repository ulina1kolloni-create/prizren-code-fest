@extends('layouts.app')

@section('title', __('app.questionnaire.title') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.questionnaire.title') }}</p>
        <h1>{{ __('app.questionnaire.title') }}<em>.</em></h1>
        <p>{{ __('app.questionnaire.intro') }}</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="auth-form-wrap questionnaire-wrap">
            <form class="form-card" action="{{ route('questionnaire.results') }}" method="POST">
                @csrf
                <label class="field-label" for="legal_need">{{ __('app.questionnaire.legal_need') }}</label>
                <input class="form-control" id="legal_need" name="legal_need" value="{{ old('legal_need', $answers['legal_need'] ?? '') }}" placeholder="{{ __('app.ui.example_legal_issue') }}">

                <label class="field-label" for="urgency">{{ __('app.questionnaire.urgency') }}</label>
                <select class="form-control" id="urgency" name="urgency">
                    <option value="">{{ __('app.home.search_label') }}</option>
                    <option value="immediate" @selected(old('urgency', $answers['urgency'] ?? '') === 'immediate')>{{ __('app.questionnaire.immediate') }}</option>
                    <option value="soon" @selected(old('urgency', $answers['urgency'] ?? '') === 'soon')>{{ __('app.questionnaire.soon') }}</option>
                    <option value="not-urgent" @selected(old('urgency', $answers['urgency'] ?? '') === 'not-urgent')>{{ __('app.questionnaire.not_urgent') }}</option>
                </select>

                <label class="field-label" for="location">{{ __('app.questionnaire.location') }}</label>
                <input class="form-control" id="location" name="location" value="{{ old('location', $answers['location'] ?? '') }}" placeholder="{{ __('app.ui.city_region_country') }}">

                <label class="field-label">{{ __('app.questionnaire.matters') }}</label>
                <div class="checkbox-list">
                    @foreach ($categories as $category)
                        <label class="check-option">
                            <input type="checkbox" name="matters[]" value="{{ $category['name'] }}" @checked(in_array($category['name'], old('matters', $answers['matters'] ?? [])))>
                            <span>{{ $category['label'] }}</span>
                        </label>
                    @endforeach
                </div>

                <button class="button button-gold button-wide" type="submit">{{ __('app.questionnaire.submit') }}</button>
                <p class="form-footnote">{{ __('app.questionnaire.note') }}</p>
            </form>
        </div>

        @if (!empty($answers['recommendations'] ?? []))
            <div class="dashboard-card recommendation-box">
                <div class="dashboard-card-heading">
                    <div>
                        <p class="eyebrow">{{ __('app.questionnaire.recommendations') }}</p>
                        <h2>{{ __('app.questionnaire.recommendations') }}</h2>
                    </div>
                </div>
                <ul class="dashboard-list">
                    @foreach ($answers['recommendations'] as $category => $score)
                        <li><strong>{{ \App\Http\Controllers\DirectoryController::categoryLabel($category) }}</strong> — {{ __('app.ui.recommendation_score', ['score' => $score]) }}</li>
                    @endforeach
                </ul>
                <div class="inline-actions">
                    <a class="button button-outline" href="{{ route('lawyers.index', ['specialization' => array_key_first($answers['recommendations'])]) }}">{{ __('app.ui.matching_lawyers') }}</a>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
