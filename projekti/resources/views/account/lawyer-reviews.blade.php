@extends('layouts.app')

@section('title', __('app.lawyer_nav.reviews') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p><h1>{{ __('app.lawyer_nav.reviews') }}<em>.</em></h1><p>{{ __('app.ui.reviews_intro') }}</p></div></section>
<section class="section"><div class="container account-dashboard">
    @if ($reviewCount)
        <div class="dashboard-card review-summary"><p class="eyebrow">{{ __('app.ui.average_rating') }}</p><strong>{{ number_format((float) $averageRating, 1) }} / 5</strong><span>★ {{ __('app.ui.reviews_count', ['count' => $reviewCount]) }}</span></div>
        @foreach ($reviews as $review)
            <article class="dashboard-card"><div class="dashboard-card-heading"><div><h2>{{ $review->user->name }}</h2><span class="review-stars" aria-label="{{ $review->rating }} / 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span></div><span>{{ $review->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</span></div>@if ($review->comment)<p>{{ $review->comment }}</p>@endif</article>
        @endforeach
        {{ $reviews->links() }}
    @else
        <div class="dashboard-card empty-state"><h2>{{ __('app.ui.no_reviews') }}</h2><p>{{ __('app.ui.review_eligibility') }}</p></div>
    @endif
</div></section>
@endsection
