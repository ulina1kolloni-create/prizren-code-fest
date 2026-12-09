@extends('layouts.app')

@section('title', __('app.specializations') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.ui.practice_areas') }}</p>
        <h1>{{ __('app.ui.specializations_headline') }}<em>.</em></h1>
        <p>{{ __('app.ui.specializations_intro') }}</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">{{ __('app.ui.find_focus') }}</p>
                <h2>{{ __('app.ui.practice_areas') }}</h2>
            </div>
            <p class="section-intro">{{ __('app.ui.every_matter_different') }}</p>
        </div>

        <div class="category-grid">
            @foreach ($categories as $index => $category)
                <a class="category-card" href="{{ auth()->check() ? route('lawyers.index', ['specialization' => $category['name']]) : route('register') }}">
                    <span class="category-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="category-mark" aria-hidden="true">{{ ['§', '⌂', '◇', '▤', '↗', '◎', '✳', '↔', '⌘', '≋'][$index % 10] }}</span>
                    <h3>{{ $category['label'] }}</h3>
                    <p>{{ $category['description'] }}</p>
                    <span class="category-link">{{ auth()->check() ? __('app.ui.explore_lawyers') : __('app.sign_up') }} <span aria-hidden="true">↗</span></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="section featured-section">
    <div class="container">
        <div class="section-heading section-heading-tight">
            <div>
                <p class="eyebrow">{{ __('app.ui.popular_matches') }}</p>
                <h2>{{ __('app.ui.featured_lawyers') }}</h2>
            </div>
            @auth<a class="text-link" href="{{ route('lawyers.index') }}">{{ __('app.ui.browse_full_directory') }} <span aria-hidden="true">→</span></a>@else<a class="text-link" href="{{ route('register') }}">{{ __('app.sign_up') }} <span aria-hidden="true">→</span></a>@endauth
        </div>

        @auth
        <div class="lawyer-grid">
            @foreach ($featuredLawyers as $lawyer)
                @include('directory.card', ['lawyer' => $lawyer])
            @endforeach
        </div>
        @else
            <p class="demo-notice">{{ __('app.ui.guest_directory_notice') }}</p>
        @endauth
    </div>
</section>
@endsection
