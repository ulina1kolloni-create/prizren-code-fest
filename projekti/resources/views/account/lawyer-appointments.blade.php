@extends('layouts.app')

@section('title', __('app.lawyer_nav.appointments') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero"><div class="container"><a class="back-link" href="{{ route('lawyer.dashboard') }}">← {{ __('app.ui.back_dashboard') }}</a><p class="eyebrow">{{ __('app.ui.lawyer_workspace') }}</p><h1>{{ __('app.lawyer_nav.appointments') }}<em>.</em></h1><p>{{ __('app.ui.appointments_intro') }}</p></div></section>
<section class="section"><div class="container account-dashboard">
    @forelse ($appointments as $appointment)
        <article class="dashboard-card">
            <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.ui.consultation_request') }} · {{ $appointment->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</p><h2>{{ $appointment->user->name }}</h2></div><span class="request-count">{{ __('app.consultation_status.' . $appointment->status) }}</span></div>
            @if ($appointment->appointment_at)
                <p><strong>{{ __('app.ui.preferred_appointment_time') }}:</strong> {{ $appointment->appointment_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }} · {{ $appointment->status === 'accepted' ? __('app.ui.appointment_confirmed') : __('app.ui.awaiting_confirmation') }}</p>
            @endif
            <p>{{ $appointment->user->email }}</p>
            <p class="request-message">{{ $appointment->message }}</p>
            <div class="request-actions">
                <a class="button button-outline button-small" href="{{ route('lawyer.cases.show', $appointment) }}">{{ __('app.case_assistant.open_case') }}</a>
                <a class="text-link" href="mailto:{{ $appointment->user->email }}">{{ __('app.ui.reply_email') }} ↗</a>
                <form method="POST" action="{{ route('lawyer.appointments.status', $appointment) }}" class="request-status-form">
                    @csrf @method('PATCH')
                    <label class="sr-only" for="status-{{ $appointment->id }}">{{ __('app.ui.update_request_status') }}</label>
                    <select class="form-control" id="status-{{ $appointment->id }}" name="status">
                        @if ($appointment->status === 'pending')
                            <option value="pending" selected disabled>{{ __('app.consultation_status.pending') }}</option>
                        @endif
                        @foreach (['accepted', 'declined', 'completed'] as $status)
                            <option value="{{ $status }}" @selected($appointment->status === $status)>{{ __('app.consultation_status.' . $status) }}</option>
                        @endforeach
                    </select>
                    <button class="button button-outline button-small" type="submit">{{ __('app.ui.update_status') }}</button>
                </form>
            </div>
        </article>
    @empty
        <div class="dashboard-card empty-state"><h2>{{ __('app.ui.no_requests') }}</h2><p>{{ __('app.ui.no_appointments_detail') }}</p></div>
    @endforelse
    {{ $appointments->links() }}
</div></section>
@endsection
