@extends('layouts.app')

@section('title', __('app.about') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.ui.about_eyebrow') }}</p>
        <h1>{{ __('app.ui.about_headline') }}<em>.</em></h1>
        <p>{{ __('app.ui.about_intro') }}</p>
    </div>
</section>

<section class="section">
    <div class="container about-layout">
        <div class="about-image-wrap">
            <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1200&q=85" alt="{{ __('app.ui.team_alt') }}" loading="lazy">
            <span class="image-caption">{{ __('app.ui.trust_caption') }}</span>
        </div>

        <div class="about-copy">
            <p class="eyebrow">{{ __('app.ui.our_purpose') }}</p>
            <h2>{{ __('app.ui.without_guesswork') }}</h2>
            <p class="about-lead">{{ __('app.ui.purpose_copy') }}</p>
            <ul class="benefit-list">
                <li>
                    <span>✓</span>
                    <div>
                        <strong>{{ __('app.ui.transparent_discovery') }}</strong>
                        <p>{{ __('app.ui.transparent_discovery_copy') }}</p>
                    </div>
                </li>
                <li>
                    <span>✓</span>
                    <div>
                        <strong>{{ __('app.ui.professional_standards') }}</strong>
                        <p>{{ __('app.ui.professional_standards_copy') }}</p>
                    </div>
                </li>
                <li>
                    <span>✓</span>
                    <div>
                        <strong>{{ __('app.ui.accessible_guidance') }}</strong>
                        <p>{{ __('app.ui.accessible_guidance_copy') }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</section>

<section class="section faq-section">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">{{ __('app.ui.what_we_value') }}</p>
                <h2>{{ __('app.ui.built_on_trust') }}</h2>
            </div>
            <p class="section-intro">{{ __('app.ui.values_intro') }}</p>
        </div>

        <div class="info-grid info-grid-compact">
            <article class="info-card">
                <span class="info-pill">{{ __('app.ui.values') }}</span>
                <h3>{{ __('app.ui.trust_transparency') }}</h3>
                <p>{{ __('app.ui.trust_transparency_copy') }}</p>
            </article>
            <article class="info-card">
                <span class="info-pill">{{ __('app.ui.approach') }}</span>
                <h3>{{ __('app.ui.professional_approachable') }}</h3>
                <p>{{ __('app.ui.professional_approachable_copy') }}</p>
            </article>
            <article class="info-card">
                <span class="info-pill">{{ __('app.ui.mission') }}</span>
                <h3>{{ __('app.ui.better_access') }}</h3>
                <p>{{ __('app.ui.better_access_copy') }}</p>
            </article>
        </div>
    </div>
</section>

<section class="section steps-section" id="how-it-works">
    <div class="container steps-layout">
        <div class="steps-intro">
            <p class="eyebrow eyebrow-light">{{ __('app.ui.simple_design') }}</p>
            <h2>{{ __('app.ui.next_step_confidence') }}</h2>
            <p>{{ __('app.ui.finding_help_stress') }}</p>
            @guest
                <a class="button button-gold" href="{{ route('register') }}">{{ __('app.sign_up') }} <span aria-hidden="true">→</span></a>
            @else
                <a class="button button-gold" href="{{ route('lawyers.index') }}">{{ __('app.find_lawyer') }} <span aria-hidden="true">→</span></a>
            @endguest
        </div>
        <div class="steps-list">
            <article class="step-item"><span>01</span><div><h3>{{ __('app.how_steps.identify') }}</h3><p>{{ __('app.how_steps.identify_copy') }}</p></div></article>
            <article class="step-item"><span>02</span><div><h3>{{ __('app.how_steps.explore') }}</h3><p>{{ __('app.how_steps.explore_copy') }}</p></div></article>
            <article class="step-item"><span>03</span><div><h3>{{ __('app.how_steps.search') }}</h3><p>{{ __('app.how_steps.search_copy') }}</p></div></article>
            <article class="step-item"><span>04</span><div><h3>{{ __('app.how_steps.compare') }}</h3><p>{{ __('app.how_steps.compare_copy') }}</p></div></article>
            <article class="step-item"><span>05</span><div><h3>{{ __('app.how_steps.account') }}</h3><p>{{ __('app.how_steps.account_copy') }}</p></div></article>
            <article class="step-item"><span>06</span><div><h3>{{ __('app.how_steps.contact') }}</h3><p>{{ __('app.how_steps.contact_copy') }}</p></div></article>
            <article class="step-item"><span>07</span><div><h3>{{ __('app.how_steps.manage') }}</h3><p>{{ __('app.how_steps.manage_copy') }}</p></div></article>
        </div>
    </div>
</section>

<section class="section faq-section">
    <div class="container">
        <div class="section-heading">
            <div><p class="eyebrow">{{ __('app.ui.good_to_know') }}</p><h2>{{ __('app.ui.things_you_might_ask') }}</h2></div>
        </div>
        <div class="info-grid info-grid-compact">
            <article class="info-card"><h3>{{ __('app.ui.browse_without_account') }}</h3><p>{{ __('app.ui.browse_without_account_answer') }}</p></article>
            <article class="info-card"><h3>{{ __('app.ui.does_counsel_advise') }}</h3><p>{{ __('app.ui.does_counsel_advise_answer') }}</p></article>
            <article class="info-card"><h3>{{ __('app.ui.profiles_real') }}</h3><p>{{ __('app.ui.profiles_real_answer') }}</p></article>
        </div>
    </div>
</section>
@endsection
