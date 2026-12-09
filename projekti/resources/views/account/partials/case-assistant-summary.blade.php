<div class="case-summary-block">
    <h3>{{ __('app.case_assistant.summary_label') }}</h3>
    <p>{{ $summary['case_summary'] ?? __('app.case_assistant.not_identified') }}</p>
</div>
<div class="case-summary-block">
    <h3>{{ __('app.case_assistant.main_issue') }}</h3>
    <p>{{ $summary['main_issue'] ?? __('app.case_assistant.not_identified') }}</p>
</div>
<div class="case-summary-columns">
    <section>
        <h3>{{ __('app.case_assistant.parties') }}</h3>
        @forelse ($summary['parties'] ?? [] as $party)
            <article><strong>{{ $party['party'] ?? '' }}</strong> · {{ $party['role'] ?? '' }}@if (!empty($party['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $party['reference'] }}</small>@endif</article>
        @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
    </section>
    <section>
        <h3>{{ __('app.case_assistant.important_dates') }}</h3>
        @forelse ($summary['important_dates'] ?? [] as $date)
            <article><strong>{{ $date['date'] ?? '' }}</strong>@if (!empty($date['deadline_state']))<span class="case-deadline-badge case-deadline-{{ $date['deadline_state'] }}">{{ __('app.case_assistant.deadline_'.$date['deadline_state']) }}</span>@endif<p>{{ $date['significance'] ?? '' }}</p>@if (!empty($date['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $date['reference'] }}</small>@endif</article>
        @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
    </section>
    <section>
        <h3>{{ __('app.case_assistant.potential_issues') }}</h3>
        @forelse ($summary['potential_issues'] ?? [] as $item)
            <article><strong>{{ $item['issue'] ?? '' }}</strong><p>{{ $item['why_review'] ?? '' }}</p>@if (!empty($item['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $item['reference'] }}</small>@endif</article>
        @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
    </section>
    <section>
        <h3>{{ __('app.case_assistant.missing_information') }}</h3>
        @forelse ($summary['missing_information'] ?? [] as $item)
            <article><strong>{{ $item['item'] ?? '' }}</strong><p>{{ $item['why'] ?? '' }}</p>@if (!empty($item['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $item['reference'] }}</small>@endif</article>
        @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
    </section>
    <section>
        <h3>{{ __('app.case_assistant.important_documents') }}</h3>
        @forelse ($summary['important_documents'] ?? [] as $item)
            <article><strong>{{ $item['document'] ?? '' }}</strong><p>{{ $item['status'] ?? '' }}</p>@if (!empty($item['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $item['reference'] }}</small>@endif</article>
        @empty<p class="case-empty-output">{{ __('app.case_assistant.no_documents') }}</p>@endforelse
    </section>
    <section>
        <h3>{{ __('app.case_assistant.suggested_next_steps') }}</h3>
        @forelse ($summary['suggested_next_steps'] ?? [] as $item)
            <article><strong>{{ $item['step'] ?? '' }}</strong><p>{{ $item['reason'] ?? '' }}</p>@if (!empty($item['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $item['reference'] }}</small>@endif</article>
        @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
    </section>
</div>
<section class="case-ai-timeline">
    <h3>{{ __('app.case_assistant.ai_timeline') }}</h3>
    @forelse ($summary['timeline'] ?? [] as $event)
        <article><time>{{ $event['date'] ?? '' }}</time><div><strong>{{ $event['event'] ?? '' }}</strong>@if (!empty($event['reference']))<small>{{ __('app.case_assistant.reference') }}: {{ $event['reference'] }}</small>@endif</div></article>
    @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
</section>
<section class="case-specializations">
    <h3>{{ __('app.case_assistant.possible_specializations') }}</h3>
    @forelse ($summary['possible_specializations'] ?? [] as $specialization)
        <span>{{ __('app.specialties.'.Illuminate\Support\Str::slug($specialization)) }}</span>
    @empty<p class="case-empty-output">{{ __('app.case_assistant.not_identified') }}</p>@endforelse
</section>
<p class="case-source-note">{{ __('app.case_assistant.ai_confidence') }}: {{ __('app.case_assistant.confidence_'.($summary['confidence'] ?? 'low')) }} · {{ __('app.case_assistant.summary_disclaimer') }}</p>
