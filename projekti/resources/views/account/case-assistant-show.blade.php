@extends('layouts.app')

@section('title', __('app.case_assistant.case_number', ['id' => $case->id]) . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero compact-page-hero">
    <div class="container">
        <a class="back-link" href="{{ route('lawyer.cases.index') }}">← {{ __('app.case_assistant.back_to_cases') }}</a>
        <p class="eyebrow">{{ __('app.case_assistant.case_number', ['id' => $case->id]) }}</p>
        <h1>{{ $case->user?->name ?? __('app.case_assistant.removed_account') }}<em>.</em></h1>
        <p>{{ __('app.case_assistant.case_intro') }}</p>
    </div>
</section>

<section class="section case-assistant-section">
    <div class="container case-assistant-layout" data-case-assistant
        data-summary-url="{{ route('lawyer.cases.summary', $case) }}"
        data-summary-save-url="{{ route('lawyer.cases.summary.save', $case) }}"
        data-tasks-url="{{ route('lawyer.cases.tasks.approve', $case) }}"
        data-chat-url="{{ route('lawyer.cases.chat', $case) }}"
        data-ai-error="{{ __('app.case_assistant.ai_error') }}"
        data-summary-saved="{{ __('app.case_assistant.summary_saved') }}"
        data-tasks-saved="{{ __('app.case_assistant.tasks_approved') }}"
        data-select-task="{{ __('app.case_assistant.select_task') }}"
        data-lawyer-label="{{ __('app.case_assistant.you') }}"
        data-assistant-label="{{ __('app.case_assistant.ai_assistant') }}">
        <script type="application/json" data-case-assistant-copy>{!! json_encode($assistantCopy, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
        <div class="case-assistant-main">
            <article class="dashboard-card case-record-card">
                <div class="dashboard-card-heading">
                    <div>
                        <p class="eyebrow">{{ __('app.case_assistant.record_facts') }}</p>
                        <h2>{{ __('app.case_assistant.case_number', ['id' => $case->id]) }}</h2>
                    </div>
                    <span class="case-status case-status-{{ $case->status }}">{{ __('app.consultation_status.'.$case->status) }}</span>
                </div>
                <div class="case-fact-grid">
                    <div><strong>{{ __('app.case_assistant.client') }}</strong><span>{{ $case->user?->name ?? __('app.case_assistant.removed_account') }}</span></div>
                    <div><strong>{{ __('app.case_assistant.client_email') }}</strong><span>{{ $case->user?->email ?? '—' }}</span></div>
                    <div><strong>{{ __('app.case_assistant.requested_at') }}</strong><span>{{ $case->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</span></div>
                    <div><strong>{{ __('app.case_assistant.appointment') }}</strong><span>{{ $case->appointment_at?->locale(app()->getLocale())->translatedFormat('j F Y, H:i') ?? __('app.case_assistant.not_scheduled') }}</span></div>
                </div>
                <div class="case-original-request">
                    <h3>{{ __('app.case_assistant.original_request') }}</h3>
                    <p>{{ $case->message }}</p>
                </div>
                <p class="case-source-note">{{ __('app.case_assistant.source_note') }}</p>
            </article>

            <article class="dashboard-card case-timeline-card">
                <div class="dashboard-card-heading">
                    <div><p class="eyebrow">{{ __('app.case_assistant.recorded_activity') }}</p><h2>{{ __('app.case_assistant.timeline') }}</h2></div>
                    <span class="request-count">{{ $timeline->count() }}</span>
                </div>
                <ol class="case-timeline">
                    @foreach ($timeline as $entry)
                        <li>
                            <time datetime="{{ $entry['at']->toIso8601String() }}">{{ $entry['at']->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</time>
                            <div>
                                <strong>{{ $entry['title'] }}</strong>
                                @if ($entry['actor'])<span>{{ $entry['actor'] }}</span>@endif
                                @if ($entry['body'])<p>{{ $entry['body'] }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
                <p class="case-source-note">{{ __('app.case_assistant.timeline_note') }}</p>
            </article>

            <article class="dashboard-card case-ai-card">
                <div class="dashboard-card-heading">
                    <div><p class="eyebrow">{{ __('app.case_assistant.ai_generated') }}</p><h2>{{ __('app.case_assistant.case_summary') }}</h2></div>
                    @if ($savedSummary)<span class="case-approved-badge">{{ __('app.case_assistant.saved_summary') }}</span>@endif
                </div>
                <div class="case-ai-output" data-case-summary-output aria-live="polite">
                    @if ($savedSummary)
                        @include('account.partials.case-assistant-summary', ['summary' => $savedSummary->summary])
                    @else
                        <p class="case-empty-output">{{ __('app.case_assistant.summary_empty') }}</p>
                    @endif
                </div>
                @if ($savedSummary)
                    <p class="case-approved-at">{{ __('app.case_assistant.approved_at') }}: {{ $savedSummary->approved_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }}</p>
                @endif
                <form class="case-consent-form" data-case-summary-form>
                    @csrf
                    <label class="document-consent">
                        <input type="checkbox" name="consent" value="1" required>
                        <span>{{ __('app.case_assistant.processing_consent') }}</span>
                    </label>
                    <button class="button button-gold" type="submit" data-summary-submit>{{ __('app.case_assistant.generate_summary') }}</button>
                    <span class="case-loading" hidden data-summary-loading role="status"><i class="document-spinner" aria-hidden="true"></i>{{ __('app.case_assistant.generating') }}</span>
                </form>
                <form class="case-save-summary-form" data-case-summary-save-form hidden>
                    @csrf
                    <button class="button button-dark" type="submit" data-summary-save-button>{{ __('app.case_assistant.approve_save_summary') }}</button>
                </form>
                <p class="case-inline-error" hidden data-summary-error role="alert"></p>
            </article>

            <article class="dashboard-card case-task-card">
                <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.case_assistant.lawyer_controlled') }}</p><h2>{{ __('app.case_assistant.case_tasks') }}</h2></div></div>
                <div data-case-suggestions @if (empty($pendingTasks)) hidden @endif>
                    <form data-case-tasks-form>
                        @csrf
                        <div class="case-suggestion-list" data-case-suggestion-list>
                            @foreach ($pendingTasks as $suggestion)
                                <label class="case-task-suggestion">
                                    <input type="checkbox" name="task_ids[]" value="{{ $suggestion['id'] }}">
                                    <span>
                                        <strong>{{ $suggestion['title'] }}</strong>
                                        @if (!empty($suggestion['reason']))<small>{{ $suggestion['reason'] }}</small>@endif
                                        @if (!empty($suggestion['due_date']))<small>{{ __('app.case_assistant.suggested_due_date') }}: {{ $suggestion['due_date'] }}</small>@endif
                                        @if (!empty($suggestion['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $suggestion['reference'] }}</small>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <button class="button button-dark" type="submit" data-tasks-submit>{{ __('app.case_assistant.approve_selected_tasks') }}</button>
                    </form>
                </div>
                <p class="case-empty-output" data-case-no-suggestions @if (!empty($pendingTasks)) hidden @endif>{{ __('app.case_assistant.tasks_empty') }}</p>
                <p class="case-inline-error" hidden data-tasks-error role="alert"></p>
                <div class="case-approved-tasks" data-case-approved-tasks>
                    @foreach ($tasks as $task)
                        <article class="case-approved-task {{ $task->status === 'completed' ? 'is-completed' : '' }}">
                            <div>
                                <strong>{{ $task->title }}</strong>
                                @if ($task->details)<p>{{ $task->details }}</p>@endif
                                @if ($task->due_date)<span>{{ __('app.case_assistant.due_date') }}: {{ $task->due_date->locale(app()->getLocale())->translatedFormat('j F Y') }}</span>@endif
                            </div>
                            @if ($task->status !== 'completed')
                                <form method="POST" action="{{ route('lawyer.cases.tasks.complete', [$case, $task]) }}">
                                    @csrf @method('PATCH')
                                    <button class="text-link" type="submit">{{ __('app.case_assistant.mark_complete') }}</button>
                                </form>
                            @else
                                <span class="case-approved-badge">{{ __('app.case_assistant.completed') }}</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </article>
        </div>

        <aside class="case-assistant-sidebar">
            <article class="dashboard-card case-privacy-card">
                <p class="eyebrow">{{ __('app.case_assistant.privacy_title') }}</p>
                <p>{{ __('app.case_assistant.privacy_copy') }}</p>
            </article>
            <article class="dashboard-card case-chat-card">
                <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.case_assistant.ai_generated') }}</p><h2>{{ __('app.case_assistant.case_chat') }}</h2></div></div>
                <div class="case-chat-prompts">
                    @foreach (['prompt_summary', 'prompt_missing', 'prompt_timeline', 'prompt_deadlines', 'prompt_updates', 'prompt_tasks'] as $prompt)
                        <button type="button" class="case-prompt-button" data-case-prompt="{{ __('app.case_assistant.'.$prompt) }}">{{ __('app.case_assistant.'.$prompt) }}</button>
                    @endforeach
                </div>
                <div class="case-chat-messages" data-case-chat-messages role="log" aria-live="polite">
                    <p class="case-chat-message case-chat-assistant">{{ __('app.case_assistant.chat_welcome') }}</p>
                </div>
                <form class="case-chat-form" data-case-chat-form>
                    @csrf
                    <label class="document-consent">
                        <input type="checkbox" name="consent" value="1" required>
                        <span>{{ __('app.case_assistant.processing_consent') }}</span>
                    </label>
                    <label class="sr-only" for="case-chat-input">{{ __('app.case_assistant.chat_placeholder') }}</label>
                    <textarea id="case-chat-input" name="message" rows="3" maxlength="2000" required placeholder="{{ __('app.case_assistant.chat_placeholder') }}" data-case-chat-input></textarea>
                    <button class="button button-dark" type="submit" data-chat-submit>{{ __('app.case_assistant.send_question') }}</button>
                    <span class="case-loading" hidden data-chat-loading role="status"><i class="document-spinner" aria-hidden="true"></i>{{ __('app.case_assistant.thinking') }}</span>
                </form>
                <p class="case-inline-error" hidden data-chat-error role="alert"></p>
            </article>
            <p class="case-assistant-disclaimer">{{ __('app.case_assistant.disclaimer') }}</p>
        </aside>
    </div>
</section>
@endsection
