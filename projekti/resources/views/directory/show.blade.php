@extends('layouts.app')

@section('title', $lawyer->name . ' — ' . __('app.ui.profile') . ' — ' . __('app.brand'))

@section('content')
<section class="profile-top"><div class="container"><a class="back-link" href="{{ route('lawyers.index') }}">← {{ __('app.ui.back_to_directory') }}</a>
    <div class="profile-header">
        <img class="profile-photo" src="{{ $lawyer->photo_url ?: 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=760&q=85' }}" alt="{{ __('app.ui.portrait_of', ['name' => $lawyer->name]) }}">
        <div class="profile-title"><div class="profile-badges"><span class="lawyer-specialty">{{ __('app.specialties.' . Illuminate\Support\Str::slug($lawyer->specialization)) }}</span>@if ($lawyer->is_demo)<span class="demo-pill">{{ __('app.ui.demo_profile') }}</span>@endif @if ($lawyer->verified_at)<span class="verified-badge">✓ {{ __('app.ui.verified') }}</span>@endif</div><h1>{{ $lawyer->name }}</h1><p>{{ $lawyer->title }}</p><div class="lawyer-facts"><span>⌖ {{ $lawyer->city }}</span><span>{{ __('app.ui.profile_years', ['years' => $lawyer->years_experience]) }}</span><span>{{ implode(', ', $lawyer->languages ?? []) }}</span></div></div>
        <div class="profile-actions">
            @if (auth()->check() && auth()->user()->role === 'lawyer')
                <a class="button button-outline" href="{{ route('lawyer.dashboard') }}">{{ __('app.ui.lawyer_dashboard') }}</a>
            @else
                <a class="button button-gold" href="{{ route('consultations.create', $lawyer) }}">{{ __('app.directory.request_consultation') }} <span aria-hidden="true">→</span></a>
                <a class="text-link" href="{{ route('lawyers.save.confirm', $lawyer) }}">♡ {{ __('app.ui.save_profile') }}</a>
            @endif
        </div>
    </div>
    @if ($lawyer->is_demo)<p class="demo-notice profile-demo-notice"><span aria-hidden="true">i</span> {{ __('app.ui.illustrative_profile_notice') }}</p>@endif
</div></section>
<section class="section profile-section"><div class="container profile-layout">
    <div class="profile-main">
        <article class="profile-content"><p class="eyebrow">{{ __('app.ui.about') }}</p><h2>{{ __('app.ui.professional_background') }}</h2><p class="profile-biography">{{ $lawyer->biography }}</p></article>
        <article class="profile-content"><p class="eyebrow">{{ __('app.ui.expertise') }}</p><h2>{{ __('app.ui.areas_of_practice') }}</h2><span class="specialty-chip">{{ __('app.specialties.' . Illuminate\Support\Str::slug($lawyer->specialization)) }}</span>@if ($lawyer->specialization_description)<p>{{ $lawyer->specialization_description }}</p>@endif</article>
        @if ($lawyer->services)<article class="profile-content"><p class="eyebrow">{{ __('app.profile_assistant.services') }}</p><h2>{{ __('app.profile_assistant.services') }}</h2><p class="profile-biography">{{ $lawyer->services }}</p></article>@endif
        <article class="profile-content"><p class="eyebrow">{{ __('app.ui.education_experience') }}</p><h2>{{ __('app.ui.qualifications') }}</h2><p>{{ $lawyer->qualifications ?: __('app.ui.no_qualifications') }}</p>@if ($lawyer->education)<p><strong>{{ __('app.ui.education') }}:</strong> {{ $lawyer->education }}</p>@endif<p><strong>{{ __('app.ui.experience') }}:</strong> {{ __('app.ui.years_experience', ['years' => $lawyer->years_experience]) }}</p></article>
        <article class="profile-content" id="reviews">
            <p class="eyebrow">{{ __('app.ui.reviews_section') }}</p>
            <h2>{{ __('app.ui.reviews_section') }}</h2>
            @if ($lawyer->reviews_count)
                <p class="profile-rating"><span class="review-stars" aria-label="{{ number_format((float) $lawyer->reviews_avg_rating, 1) }} / 5">{{ number_format((float) $lawyer->reviews_avg_rating, 1) }} ★</span> · {{ __('app.ui.reviews_count', ['count' => $lawyer->reviews_count]) }}</p>
                @foreach ($lawyer->reviews as $review)
                    <article class="public-review"><div><strong>{{ __('app.ui.client_review') }}</strong><span class="review-stars" aria-label="{{ $review->rating }} / 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span><time>{{ $review->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time></div>@if ($review->comment)<p>{{ $review->comment }}</p>@endif</article>
                @endforeach
            @else
                <p>{{ __('app.ui.no_reviews') }}</p>
            @endif

            @if ($eligibleReview)
                <form class="review-form" method="POST" action="{{ route('consultations.review.store', $eligibleReview) }}">
                    @csrf
                    <h3>{{ __('app.ui.rate_lawyer') }}</h3>
                    <label class="field-label" for="rating">{{ __('app.ui.your_rating') }}</label>
                    <select class="form-control" id="rating" name="rating" required>
                        <option value="">{{ __('app.ui.choose_rating') }}</option>
                        @foreach (range(5, 1) as $rating)
                            <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} / 5</option>
                        @endforeach
                    </select>
                    @error('rating')<p class="field-error">{{ $message }}</p>@enderror
                    <label class="field-label" for="review-comment">{{ __('app.ui.rating_comment') }}</label>
                    <textarea class="form-control" id="review-comment" name="comment" rows="4" maxlength="2000">{{ old('comment') }}</textarea>
                    @error('comment')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="form-footnote">{{ __('app.ui.rating_comment_hint') }}</p>
                    <button class="button button-dark" type="submit">{{ __('app.ui.submit_review') }}</button>
                </form>
            @elseif (auth()->user()->role === 'client')
                <p class="form-footnote">{{ __('app.ui.review_eligibility') }}</p>
            @endif
        </article>
    </div>
    <aside class="profile-sidebar"><div class="profile-info-card"><p class="eyebrow">{{ __('app.ui.profile_details') }}</p><dl><div><dt>{{ __('app.ui.location') }}</dt><dd>{{ $lawyer->city }}</dd></div><div><dt>{{ __('app.ui.languages') }}</dt><dd>{{ implode(', ', $lawyer->languages ?? []) ?: __('app.ui.not_listed') }}</dd></div><div><dt>{{ __('app.ui.consultation') }}</dt><dd>{{ $lawyer->consultation_fee !== null ? '$'.number_format($lawyer->consultation_fee) : __('app.ui.fee_not_listed') }}</dd></div>@if ($lawyer->email)<div><dt>{{ __('app.ui.public_contact') }}</dt><dd><a href="mailto:{{ $lawyer->email }}">{{ $lawyer->email }}</a></dd></div>@endif @if ($lawyer->phone)<div><dt>{{ __('app.ui.phone') }}</dt><dd>{{ $lawyer->phone }}</dd></div>@endif</dl>
    @if (auth()->user()->role !== 'lawyer')<a class="button button-dark button-wide" href="{{ route('consultations.create', $lawyer) }}">{{ __('app.directory.request_consultation') }}</a>@endif
    <p class="sidebar-note">{{ __('app.ui.request_not_confirmed') }}</p></div></aside>
</div></section>
@endsection
