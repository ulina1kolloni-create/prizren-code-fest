@extends('layouts.app')

@section('title', __('app.lawyer_nav.clients') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p><h1>{{ __('app.lawyer_nav.clients') }}<em>.</em></h1><p>{{ __('app.ui.clients_intro') }}</p></div></section>
<section class="section"><div class="container account-dashboard">
    @forelse ($clients as $client)
        @php($latestRequest = $client->consultationRequests->first())
        <article class="dashboard-card client-record">
            <div><p class="eyebrow">{{ __('app.ui.client_record') }}</p><h2>{{ $client->name }}</h2><a href="mailto:{{ $client->email }}">{{ $client->email }}</a></div>
            <div><span>{{ __('app.ui.client_request_count', ['count' => $client->lawyer_requests_count]) }}</span>
                @if ($latestRequest)
                    <span>{{ __('app.ui.last_contact') }}: {{ $latestRequest->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</span>
                    <span>{{ __('app.consultation_status.' . $latestRequest->status) }}</span>
                @endif
            </div>
            <a class="button button-outline button-small" href="{{ route('lawyer.messages') }}">{{ __('app.lawyer_nav.messages') }}</a>
        </article>
    @empty
        <div class="dashboard-card empty-state"><h2>{{ __('app.ui.no_clients_yet') }}</h2><p>{{ __('app.ui.no_clients_detail') }}</p></div>
    @endforelse
    {{ $clients->links() }}
</div></section>
@endsection
