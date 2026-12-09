@extends('layouts.app')

@section('title', __('app.lawyer_nav.messages') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p><h1>{{ __('app.lawyer_nav.messages') }}<em>.</em></h1><p>{{ __('app.ui.messages_intro') }}</p></div></section>
<section class="section"><div class="container account-dashboard">
    @forelse ($messages as $message)
        <article class="dashboard-card">
            <div class="dashboard-card-heading"><div><p class="eyebrow">{{ $message->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }} · {{ __('app.consultation_status.' . $message->status) }}</p><h2>{{ $message->user->name }}</h2></div><a class="button button-outline button-small" href="{{ route('consultations.messages', $message) }}">{{ __('app.ui.open_conversation') }} →</a></div>
            <p>{{ $message->user->email }}</p>
            <p class="request-message">{{ $message->messages->first()?->body ?? $message->message }}</p>
        </article>
    @empty
        <div class="dashboard-card empty-state"><h2>{{ __('app.ui.no_messages_yet') }}</h2><p>{{ __('app.ui.no_messages_detail') }}</p></div>
    @endforelse
    {{ $messages->links() }}
</div></section>
@endsection
