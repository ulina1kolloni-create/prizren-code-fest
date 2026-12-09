@extends('layouts.app')

@section('title', __('app.case_assistant.title') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero">
    <div class="container">
        <a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a>
        <p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p>
        <h1>{{ __('app.case_assistant.title') }}<em>.</em></h1>
        <p>{{ __('app.case_assistant.index_intro') }}</p>
    </div>
</section>

<section class="section">
    <div class="container account-dashboard case-list">
        @forelse ($cases as $case)
            <article class="dashboard-card case-list-card">
                <div>
                    <p class="eyebrow">{{ __('app.case_assistant.case_number', ['id' => $case->id]) }}</p>
                    <h2>{{ $case->user?->name ?? __('app.case_assistant.removed_account') }}</h2>
                    <p>{{ __('app.consultation_status.'.$case->status) }} · {{ $case->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</p>
                </div>
                <div class="case-list-meta">
                    <span>{{ __('app.case_assistant.message_count', ['count' => $case->messages_count]) }}</span>
                    @if ($case->appointment_at)
                        <span>{{ __('app.case_assistant.next_appointment') }}: {{ $case->appointment_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</span>
                    @endif
                </div>
                <p class="case-list-excerpt">{{ Illuminate\Support\Str::limit($case->message, 240) }}</p>
                <a class="button button-dark" href="{{ route('lawyer.cases.show', $case) }}">{{ __('app.case_assistant.open_case') }} <span aria-hidden="true">→</span></a>
            </article>
        @empty
            <div class="dashboard-card empty-state">
                <h2>{{ __('app.case_assistant.no_cases') }}</h2>
                <p>{{ __('app.case_assistant.no_cases_detail') }}</p>
            </div>
        @endforelse
        {{ $cases->links() }}
    </div>
</section>
@endsection
