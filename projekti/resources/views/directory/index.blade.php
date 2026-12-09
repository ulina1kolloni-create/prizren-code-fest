@extends('layouts.app')

@section('title', ($pageTitle ?? __('app.find_lawyer')) . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">{{ __('app.ui.directory_eyebrow') }}</p><h1>{{ $pageTitle ?? __('app.find_lawyer') }}<em>.</em></h1><p>{{ __('app.ui.directory_intro') }}</p>
    <form class="directory-search" action="{{ route('lawyers.index') }}" method="GET">
        <label class="sr-only" for="directory-q">{{ __('app.ui.search_description') }}</label>
        <input class="form-control" id="directory-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('app.directory.search_placeholder') }}">
        <button class="button button-gold" type="submit">{{ __('app.directory.search_button') }} <span aria-hidden="true">→</span></button>
    </form>
</div></section>

<section class="section directory-section"><div class="container directory-layout">
    @if (!empty($filters) || !isset($pageTitle))
    <aside class="filter-panel" aria-label="{{ __('app.ui.filter_lawyers') }}">
        <div class="filter-heading"><h2>{{ __('app.directory.refine') }}</h2><a href="{{ route('lawyers.index') }}">{{ __('app.directory.clear') }}</a></div>
        <form action="{{ route('lawyers.index') }}" method="GET">
            @if (!empty($filters['q']))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
            <label class="field-label" for="filter-specialization">{{ __('app.ui.legal_specialization') }}</label>
            <select class="form-control" id="filter-specialization" name="specialization"><option value="">{{ __('app.directory.all_areas') }}</option>@foreach ($categories as $category)<option value="{{ $category['name'] }}" @selected(($filters['specialization'] ?? '') === $category['name'])>{{ $category['label'] }}</option>@endforeach</select>
            <label class="field-label" for="filter-location">{{ __('app.directory.location') }}</label><input class="form-control" id="filter-location" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="{{ __('app.ui.city_region') }}">
            <label class="field-label" for="filter-experience">{{ __('app.directory.min_experience') }}</label><select class="form-control" id="filter-experience" name="experience"><option value="">{{ __('app.ui.any_experience') }}</option>@foreach ([5, 10, 15, 20] as $years)<option value="{{ $years }}" @selected((string) ($filters['experience'] ?? '') === (string) $years)>{{ __('app.ui.years_plus', ['years' => $years]) }}</option>@endforeach</select>
            <label class="field-label" for="filter-language">{{ __('app.directory.language') }}</label><select class="form-control" id="filter-language" name="language"><option value="">{{ __('app.ui.any_language') }}</option>@foreach (['English', 'Spanish', 'French', 'Arabic', 'Mandarin', 'German'] as $language)<option value="{{ $language }}" @selected(($filters['language'] ?? '') === $language)>{{ __('app.languages.' . Illuminate\Support\Str::slug($language)) }}</option>@endforeach</select>
            <label class="field-label" for="filter-price">{{ __('app.directory.max_fee') }}</label><select class="form-control" id="filter-price" name="max_price"><option value="">{{ __('app.ui.any_price') }}</option>@foreach ([100, 200, 300, 500] as $price)<option value="{{ $price }}" @selected((string) ($filters['max_price'] ?? '') === (string) $price)>{{ __('app.ui.up_to_price', ['price' => $price]) }}</option>@endforeach</select>
            <label class="field-label" for="filter-sort">{{ __('app.directory.sort') }}</label><select class="form-control" id="filter-sort" name="sort"><option value="relevance" @selected(($filters['sort'] ?? 'relevance') === 'relevance')>{{ __('app.ui.relevance') }}</option><option value="experience" @selected(($filters['sort'] ?? '') === 'experience')>{{ __('app.ui.most_experienced') }}</option><option value="price" @selected(($filters['sort'] ?? '') === 'price')>{{ __('app.ui.price_low_high') }}</option></select>
            <button class="button button-dark button-wide filter-submit" type="submit">{{ __('app.directory.apply_filters') }}</button>
        </form>
    </aside>
    @endif
    <div class="directory-results">
        <div class="results-heading"><div><p class="eyebrow">{{ __('app.ui.your_search') }}</p><h2>{{ $lawyers->total() }} {{ __('app.ui.profiles_to_explore') }}</h2></div>@if (isset($pageTitle))<a class="text-link" href="{{ route('lawyers.index') }}">{{ __('app.ui.browse_all_lawyers') }} →</a>@endif</div>
        <p class="demo-notice"><span aria-hidden="true">i</span> {{ __('app.ui.sample_profiles_notice') }}</p>
        @if ($lawyers->isNotEmpty())
            <div class="lawyer-grid lawyer-grid-directory">@foreach ($lawyers as $lawyer)@include('directory.card', ['lawyer' => $lawyer])@endforeach</div>
            <div class="pagination-wrap">{{ $lawyers->links() }}</div>
        @else
            <div class="empty-state"><span class="empty-mark">⌕</span><h3>{{ __('app.directory.empty') }}</h3><p>{{ __('app.directory.empty_message') }}</p><a class="button button-outline" href="{{ route('lawyers.index') }}">{{ __('app.directory.reset_search') }}</a></div>
        @endif
    </div>
</div></section>
@endsection
