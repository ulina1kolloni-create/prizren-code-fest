@extends('layouts.app')

@section('title', __('app.client_nav.messages') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('client.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.dashboard') }}</p><h1>{{ __('app.client_nav.messages') }}<em>.</em></h1><p>{{ __('app.ui.conversation_intro') }}</p></div></section>
<section class="section"><div class="container account-dashboard">
    @forelse ($conversations as $conversation)
        <article class="dashboard-card">
            <div class="dashboard-card-heading">
                <div><p class="eyebrow">{{ __('app.consultation_status.' . $conversation->status) }}</p><h2>{{ $conversation->lawyer->name }}</h2></div>
                <a class="button button-outline button-small" href="{{ route('consultations.messages', $conversation) }}">{{ __('app.ui.open_conversation') }} →</a>
            </div>
            <p>{{ __('app.specialties.' . Illuminate\Support\Str::slug($conversation->lawyer->specialization)) }} · {{ $conversation->lawyer->city }}</p>
            <p>{{ $conversation->messages->first()?->body ?? $conversation->message }}</p>
        </article>
    @empty
        <div class="dashboard-card empty-state"><h2>{{ __('app.ui.no_conversations') }}</h2><p>{{ __('app.ui.no_conversations_detail') }}</p><a class="button button-dark" href="{{ route('lawyers.index') }}">{{ __('app.find_lawyer') }}</a></div>
    @endforelse
    {{ $conversations->links() }}
</div></section>
@endsection
