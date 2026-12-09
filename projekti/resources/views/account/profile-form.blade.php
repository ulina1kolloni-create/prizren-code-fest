@extends('layouts.app')

@section('title', ($profile ? __('app.ui.edit_profile') : __('app.ui.create_profile')) . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.ui.profile_page') }}</p><h1>{{ $profile ? __('app.ui.edit_your_profile') : __('app.ui.create_your_profile') }}<em>.</em></h1><p>{{ __('app.ui.profile_accuracy') }}</p></div></section>
<section class="section"><div class="container narrow-container"><form class="form-card wide-form profile-edit-form" method="POST" action="{{ route('lawyer.profile.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
    <div class="form-two-columns">
        <div><label class="field-label" for="name">{{ __('app.ui.professional_name') }}</label><input class="form-control" id="name" name="name" value="{{ old('name', $profile?->name ?? auth()->user()->name) }}" required>@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="title">{{ __('app.ui.professional_title') }}</label><input class="form-control" id="title" name="title" value="{{ old('title', $profile?->title) }}" placeholder="{{ __('app.ui.attorney_title_placeholder') }}" required>@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="specialization">{{ __('app.ui.primary_specialization') }}</label><select class="form-control" id="specialization" name="specialization" required><option value="">{{ __('app.ui.choose_legal_area') }}</option>@foreach ($categories as $category)<option value="{{ $category['name'] }}" @selected(old('specialization', $profile?->specialization) === $category['name'])>{{ $category['label'] }}</option>@endforeach</select>@error('specialization')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="city">{{ __('app.ui.office_location') }}</label><input class="form-control" id="city" name="city" value="{{ old('city', $profile?->city) }}" required>@error('city')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="years_experience">{{ __('app.ui.years_experience_label') }}</label><input class="form-control" id="years_experience" name="years_experience" type="number" min="0" max="60" value="{{ old('years_experience', $profile?->years_experience ?? 0) }}" required>@error('years_experience')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="languages">{{ __('app.ui.languages_spoken') }}</label><input class="form-control" id="languages" name="languages" value="{{ old('languages', implode(', ', $profile?->languages ?? [])) }}" placeholder="{{ __('app.ui.languages_placeholder') }}" required>@error('languages')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="consultation_fee">{{ __('app.ui.consultation_fee_optional') }}</label><input class="form-control" id="consultation_fee" name="consultation_fee" type="number" min="0" value="{{ old('consultation_fee', $profile?->consultation_fee) }}">@error('consultation_fee')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="phone">{{ __('app.ui.public_phone_optional') }}</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $profile?->phone) }}">@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="field-label" for="public_email">{{ __('app.ui.public_email_optional') }}</label><input class="form-control" id="public_email" name="public_email" type="email" value="{{ old('public_email', $profile?->email) }}">@error('public_email')<p class="field-error">{{ $message }}</p>@enderror</div>
    </div>
    <label class="field-label" for="photo_url">{{ __('app.ui.profile_photo_url') }}</label><input class="form-control" id="photo_url" name="photo_url" type="url" value="{{ old('photo_url', $profile?->photo_url) }}" placeholder="https://…">@error('photo_url')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="summary">{{ __('app.ui.short_introduction') }}</label><textarea class="form-control" id="summary" name="summary" rows="3" maxlength="300" required>{{ old('summary', $profile?->summary) }}</textarea>@error('summary')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="biography">{{ __('app.ui.professional_background') }}</label><textarea class="form-control textarea-control" id="biography" name="biography" rows="7" minlength="40" required>{{ old('biography', $profile?->biography) }}</textarea>@error('biography')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="specialization_description">{{ __('app.profile_assistant.specialization_description') }}</label><textarea class="form-control" id="specialization_description" name="specialization_description" rows="3" maxlength="1200">{{ old('specialization_description', $profile?->specialization_description) }}</textarea>@error('specialization_description')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="services">{{ __('app.profile_assistant.services') }}</label><textarea class="form-control" id="services" name="services" rows="4" maxlength="5000">{{ old('services', $profile?->services) }}</textarea>@error('services')<p class="field-error">{{ $message }}</p>@enderror
    <label class="field-label" for="qualifications">{{ __('app.ui.qualifications_optional') }}</label><textarea class="form-control" id="qualifications" name="qualifications" rows="3">{{ old('qualifications', $profile?->qualifications) }}</textarea>
    <label class="field-label" for="education">{{ __('app.ui.education_optional') }}</label><input class="form-control" id="education" name="education" value="{{ old('education', $profile?->education) }}">
    <label class="field-label" for="credential">Professional credential document (PDF, JPG or PNG; max 5 MB)</label><input class="form-control" id="credential" name="credential" type="file" accept=".pdf,.jpg,.jpeg,.png">
    @if ($profile?->documents?->isNotEmpty())
        <p class="form-footnote">Private documents submitted for review:
            @foreach ($profile->documents as $document) {{ $document->original_name }}{{ $loop->last ? '' : ', ' }} @endforeach
        </p>
    @endif
    @if ($profile && $profile->verification_status !== 'approved')
        <p class="form-footnote">{{ __('app.ui.verification_status') }}: {{ __('admin.statuses.' . $profile->verification_status) }}. {{ $profile->verification_notes }}</p>
    @endif
    <p class="form-footnote">{{ __('app.ui.profile_verification_note') }}</p>
    <button class="button button-dark" type="submit">{{ __('app.ui.save_profile') }} <span aria-hidden="true">→</span></button>
</form></div></section>
@endsection
