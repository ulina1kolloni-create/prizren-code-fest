@extends('layouts.app')

@section('title', __('app.brand') . ' — ' . __('app.find_lawyer'))

@section('content')
<section class="hero" id="home">
    <div class="hero-image" aria-hidden="true"></div>
    <div class="hero-justice-symbol" aria-hidden="true"></div>
    <div class="container hero-content">
        <div class="hero-copy">
            <p class="eyebrow eyebrow-light"><span></span> {{ __('app.page_home.eyebrow') }}</p>
            <h1>{{ __('app.page_home.headline') }}</h1>
            <p class="hero-description">{{ __('app.page_home.description') }}</p>
            <a class="button button-hero-outline" href="{{ route('about') }}#how-it-works">{{ __('app.page_home.cta') }} <span aria-hidden="true">→</span></a>
        </div>
        @auth
        <form class="search-panel" action="{{ route('lawyers.index') }}" method="GET">
            <div class="search-panel-heading">
                <div><span class="search-icon" aria-hidden="true">⌕</span><strong>{{ __('app.page_home.search_title') }}</strong></div>
                <span>{{ __('app.page_home.search_free') }}</span>
            </div>
            <label class="field-label" for="hero-q">{{ __('app.page_home.search_label') }}</label>
            <input class="form-control" type="search" id="hero-q" name="q" placeholder="{{ __('app.page_home.search_placeholder') }}">
            <div class="search-fields">
                <div>
                    <label class="field-label" for="hero-specialization">{{ __('app.page_home.specialization') }}</label>
                    <select class="form-control" name="specialization" id="hero-specialization">
                        <option value="">{{ __('app.page_home.all_specializations') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category['name'] }}">{{ $category['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="hero-location">{{ __('app.page_home.location') }}</label>
                    <input class="form-control" type="search" name="location" id="hero-location" placeholder="{{ __('app.page_home.location_placeholder') }}">
                </div>
            </div>
            <button class="button button-gold button-wide" type="submit">{{ __('app.page_home.search_button') }} <span aria-hidden="true">→</span></button>
            <p class="search-note">{{ __('app.page_home.search_note') }}</p>
        </form>
        @else
        <div class="search-panel">
            <div class="search-panel-heading"><div><span class="search-icon" aria-hidden="true">⌕</span><strong>{{ __('app.ui.guest_directory_cta') }}</strong></div></div>
            <p>{{ __('app.ui.guest_directory_notice') }}</p>
            <a class="button button-gold button-wide" href="{{ route('register') }}">{{ __('app.sign_up') }} <span aria-hidden="true">→</span></a>
            <p class="search-note"><a href="{{ route('login') }}">{{ __('app.log_in') }}</a></p>
        </div>
        @endauth
    </div>
    <div class="hero-footnote"><span class="hero-line"></span> {{ __('app.page_home.legal_support_made_easier') }}</div>
</section>

<section class="trust-strip">
    <div class="container trust-strip-inner">
        <div><span class="trust-icon">01</span><p><strong>{{ __('app.ui.search_with_purpose') }}</strong><span>{{ __('app.ui.find_specialists_need') }}</span></p></div>
        <div><span class="trust-icon">02</span><p><strong>{{ __('app.ui.compare_with_clarity') }}</strong><span>{{ __('app.ui.review_experience') }}</span></p></div>
        <div><span class="trust-icon">03</span><p><strong>{{ __('app.ui.connect_on_terms') }}</strong><span>{{ __('app.ui.reach_out_ready') }}</span></p></div>
    </div>
</section>

<section class="section section-categories" id="specializations">
    <div class="container">
        <div class="section-heading">
            <div><p class="eyebrow">{{ __('app.ui.find_focus') }}</p><h2>{{ __('app.ui.legal_help_moments') }}</h2></div>
            <p class="section-intro">{{ __('app.ui.every_matter_different') }}</p>
        </div>
        <div class="category-grid">
            @foreach ($categories as $index => $category)
                <a class="category-card" href="{{ auth()->check() ? route('lawyers.index', ['specialization' => $category['name']]) : route('specializations') }}">
                    <span class="category-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="category-mark" aria-hidden="true">{{ ['§', '⌂', '◇', '▤', '↗', '◎', '✳', '↔', '⌘', '≋'][$index % 10] }}</span>
                    <h3>{{ $category['label'] }}</h3>
                    <p>{{ $category['description'] }}</p>
                    <span class="category-link">{{ __('app.ui.explore_lawyers') }} <span aria-hidden="true">↗</span></span>
                </a>
            @endforeach
        </div>
        @auth
            <div class="center-action"><a class="text-link" href="{{ route('lawyers.index') }}">{{ __('app.ui.explore_all_lawyers') }} <span aria-hidden="true">→</span></a></div>
        @endauth
    </div>
</section>

@auth
<section class="section featured-section" id="lawyers">
    <div class="container">
        <div class="section-heading section-heading-tight">
            <div><p class="eyebrow">{{ __('app.ui.place_begin') }}</p><h2>{{ __('app.ui.meet_directory') }}</h2></div>
            <a class="text-link" href="{{ route('lawyers.index') }}">{{ __('app.ui.view_directory') }} <span aria-hidden="true">→</span></a>
        </div>
        <p class="demo-notice"><span aria-hidden="true">i</span> {{ __('app.ui.directory_demo') }}</p>
        <div class="lawyer-grid">
            @forelse ($featuredLawyers as $lawyer)
                @include('directory.card', ['lawyer' => $lawyer])
            @empty
                <div class="empty-state"><h3>{{ __('app.ui.search_starts_here') }}</h3><p>{{ __('app.ui.profiles_added') }}</p><a class="button" href="{{ route('lawyers.index') }}">{{ __('app.ui.browse_directory') }}</a></div>
            @endforelse
        </div>
    </div>
</section>
@else
<section class="section featured-section"><div class="container"><div class="empty-state"><h2>{{ __('app.ui.guest_directory_cta') }}</h2><p>{{ __('app.ui.guest_directory_notice') }}</p><a class="button button-gold" href="{{ route('register') }}">{{ __('app.sign_up') }}</a></div></div></section>
@endauth

<section class="section steps-section" id="how-it-works">
    <div class="container steps-layout">
        <div class="steps-intro"><p class="eyebrow eyebrow-light">{{ __('app.ui.simple_design') }}</p><h2>{{ __('app.ui.next_step_confidence') }}</h2><p>{{ __('app.ui.finding_help_stress') }}</p><a class="button button-gold" href="{{ route('about') }}#how-it-works">{{ __('app.how_it_works') }} <span aria-hidden="true">→</span></a></div>
        <div class="steps-list">
            <article class="step-item"><span>01</span><div><h3>{{ __('app.ui.describe_case') }}</h3><p>{{ __('app.ui.search_by_issue') }}</p></div></article>
            <article class="step-item"><span>02</span><div><h3>{{ __('app.ui.compare_lawyers') }}</h3><p>{{ __('app.ui.review_public_profiles') }}</p></div></article>
            <article class="step-item"><span>03</span><div><h3>{{ __('app.ui.connect_lawyer') }}</h3><p>{{ __('app.ui.create_client_account') }}</p></div></article>
        </div>
    </div>
</section>

<section class="section about-section" id="about">
    <div class="container about-layout">
        <div class="about-image-wrap"><img src="https://images.unsplash.com/photo-1505664194779-8beaceb93744?auto=format&fit=crop&w=1000&q=85" alt="{{ __('app.ui.trust_caption') }}" loading="lazy"><span class="image-caption">{{ __('app.ui.legal_discovery') }}</span></div>
        <div class="about-copy"><p class="eyebrow">{{ __('app.ui.why_counsel') }}</p><h2>{{ __('app.ui.legal_discovery') }}</h2><p class="about-lead">{{ __('app.ui.right_professional') }}</p>
            <ul class="benefit-list">
                <li><span>✓</span><div><strong>{{ __('app.ui.easier_discovery') }}</strong><p>{{ __('app.ui.explore_specialties') }}</p></div></li>
                <li><span>✓</span><div><strong>{{ __('app.ui.search_fits_needs') }}</strong><p>{{ __('app.ui.refine_search') }}</p></div></li>
                <li><span>✓</span><div><strong>{{ __('app.ui.transparent_profiles') }}</strong><p>{{ __('app.ui.review_before_contact') }}</p></div></li>
                <li><span>✓</span><div><strong>{{ __('app.ui.private_by_default') }}</strong><p>{{ __('app.ui.private_information') }}</p></div></li>
            </ul>
        </div>
    </div>
</section>

<section class="faq-section section" id="faq">
    <div class="container faq-layout">
        <div><p class="eyebrow">{{ __('app.ui.good_to_know') }}</p><h2>{{ __('app.ui.things_you_might_ask') }}</h2></div>
        <div class="faq-list">
            <details><summary>{{ __('app.ui.browse_without_account') }}<span>+</span></summary><p>{{ __('app.ui.browse_without_account_answer') }}</p></details>
            <details><summary>{{ __('app.ui.does_counsel_advise') }}<span>+</span></summary><p>{{ __('app.ui.does_counsel_advise_answer') }}</p></details>
            <details><summary>{{ __('app.ui.profiles_real') }}<span>+</span></summary><p>{{ __('app.ui.profiles_real_answer') }}</p></details>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container cta-inner"><div><p class="eyebrow eyebrow-light">{{ __('app.ui.next_step_starts') }}</p><h2>{{ __('app.ui.find_someone_understands') }}</h2></div>@auth<a class="button button-gold" href="{{ route('lawyers.index') }}">{{ __('app.ui.explore_directory') }} <span aria-hidden="true">→</span></a>@else<a class="button button-gold" href="{{ route('register') }}">{{ __('app.sign_up') }} <span aria-hidden="true">→</span></a>@endauth</div>
</section>
<section class="policy-section"><div class="container policy-grid">
    <article id="privacy"><p class="eyebrow">{{ __('app.ui.your_information') }}</p><h2>{{ __('app.ui.privacy') }}</h2><p>{{ __('app.ui.privacy_copy') }}</p></article>
    <article id="terms"><p class="eyebrow">{{ __('app.ui.using_counsel') }}</p><h2>{{ __('app.ui.terms_disclaimer') }}</h2><p>{{ __('app.ui.terms_copy') }}</p></article>
</div></section>
@endsection
