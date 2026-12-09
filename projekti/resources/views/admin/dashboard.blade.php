@extends('admin.layout')

@section('title', __('admin.dashboard.title'))
@section('heading', __('admin.dashboard.title'))

@section('content')
    <div class="admin-page-intro">
        <div><p>{{ __('admin.dashboard.health') }}</p><h2>{{ __('admin.dashboard.intro') }}</h2><span>{{ __('admin.dashboard.database_totals') }}</span></div>
        @if (auth()->user()->hasAdminPermission('reports'))
            <a class="admin-button admin-button-outline" href="{{ route('admin.activity.index') }}">{{ __('admin.dashboard.audit_trail') }} <span>→</span></a>
        @endif
    </div>

    <section class="admin-stat-grid" aria-label="{{ __('admin.dashboard.statistics') }}">
        @foreach ([
            [__('admin.dashboard.registered_lawyers'), $stats['lawyers'], '♙', 'blue'],
            [__('admin.dashboard.registered_clients'), $stats['clients'], '♧', 'gold'],
            [__('admin.dashboard.active_verified_lawyers'), $stats['active_lawyers'], '✓', 'green'],
            [__('admin.dashboard.pending_applications'), $stats['pending_lawyers'], '◷', 'orange'],
            [__('admin.dashboard.rejected_applications'), $stats['rejected_lawyers'], '×', 'red'],
            [__('admin.dashboard.suspended_accounts'), $stats['suspended_accounts'], '⊘', 'red'],
            [__('admin.dashboard.all_appointments'), $stats['appointments'], '▣', 'blue'],
            [__('admin.dashboard.pending_appointments'), $stats['pending_appointments'], '◷', 'orange'],
            [__('admin.dashboard.completed_appointments'), $stats['completed_appointments'], '✓', 'green'],
            [__('admin.dashboard.cancelled_rejected'), $stats['cancelled_appointments'], '×', 'red'],
            [__('admin.dashboard.platform_users'), $stats['users'], '♙', 'gold'],
            [__('admin.dashboard.registrations_week'), $stats['new_week'], '↗', 'green'],
            [__('admin.dashboard.registrations_month'), $stats['new_month'], '↗', 'blue'],
        ] as [$label, $value, $icon, $color])
            <article class="admin-stat-card">
                <span class="admin-stat-icon admin-{{ $color }}">{{ $icon }}</span>
                <span class="admin-stat-label">{{ $label }}</span>
                <strong>{{ number_format($value) }}</strong>
                <small>{{ __('admin.dashboard.database_count') }}</small>
            </article>
        @endforeach
    </section>

    @php
        $registrationGrowth = $analytics['metrics']['growth']['registrations'];
        $bookingGrowth = $analytics['metrics']['growth']['bookings'];
        $maxUsers = max(1, (int) $registrationMonths->max('users'));
        $maxAppointments = max(1, (int) $registrationMonths->max('appointments'));
        $maxActiveClients = max(1, (int) $registrationMonths->max('active_clients'));
        $maxSpecialization = max(1, (int) $specializationCounts->max('total'));
        $maxAccountType = max(1, $stats['lawyers'], $stats['clients']);
        $requestedSpecializations = collect($analytics['specializations'])->sortByDesc('requests')->take(6);
        $maxSupply = max(1, (int) $requestedSpecializations->max('available_lawyers'));
        $maxDemand = max(1, (int) $requestedSpecializations->max('requests'));
        $insightsUiCopy = [
            'insightsEmpty' => __('admin.insights.insights_empty'),
            'insightsError' => __('admin.insights.insights_error'),
            'loading' => __('admin.insights.insights_loading'),
            'insightHeading' => __('admin.insights.insight_heading'),
            'chatWelcome' => __('admin.insights.chat_welcome'),
            'chatThinking' => __('admin.insights.chat_thinking'),
            'chatError' => __('admin.insights.chat_error'),
            'assistant' => __('admin.insights.chat_title'),
            'administrator' => auth()->user()->name,
            'recommendation' => __('admin.insights.suggestion_label'),
            'examples' => __('admin.insights.chat_examples'),
        ];
        $adminAssistantUiCopy = [
            'title' => __('admin.assistant.title'),
            'welcome' => __('admin.assistant.welcome'),
            'loading' => __('admin.assistant.loading'),
            'confirming' => __('admin.assistant.confirming'),
            'confirm' => __('admin.assistant.confirm'),
            'cancel' => __('admin.assistant.cancel'),
            'confirmBeforeAction' => __('admin.assistant.confirm_before_action'),
            'clear' => __('admin.assistant.clear'),
            'send' => __('admin.assistant.send'),
            'assistant' => __('admin.assistant.title'),
            'administrator' => auth()->user()->name,
            'resultTotal' => __('admin.assistant.result_total'),
            'resultShown' => __('admin.assistant.result_shown'),
            'noResults' => __('admin.assistant.no_results'),
            'examples' => __('admin.assistant.examples'),
        ];
    @endphp
    <form class="admin-insights-filter" method="GET" action="{{ route('admin.dashboard') }}">
        <div><label for="insights-from">{{ __('admin.insights.from') }}</label><input id="insights-from" type="date" name="from" value="{{ $analytics['filters']['from'] }}" required></div>
        <div><label for="insights-to">{{ __('admin.insights.to') }}</label><input id="insights-to" type="date" name="to" value="{{ $analytics['filters']['to'] }}" required></div>
        <button class="admin-button" type="submit">{{ __('admin.insights.apply') }}</button>
        @if (auth()->user()->hasAdminPermission('reports'))
            <a class="admin-button admin-button-outline" href="{{ route('admin.reports.insights', $analytics['filters']) }}">{{ __('admin.insights.export') }} ↓</a>
        @endif
    </form>

    <section class="admin-stat-grid admin-period-stat-grid" aria-label="{{ __('admin.insights.period') }}">
        @foreach ([
            [__('admin.insights.new_lawyers'), $analytics['metrics']['period_lawyer_registrations'], 'blue'],
            [__('admin.insights.new_clients'), $analytics['metrics']['period_client_registrations'], 'gold'],
            [__('admin.insights.period_bookings'), $analytics['metrics']['bookings']['total'], 'orange'],
            [__('admin.insights.active_clients_period'), $analytics['metrics']['period_active_clients'], 'green'],
            [__('admin.insights.active_lawyer_accounts'), $analytics['metrics']['lawyers']['active_accounts'], 'green'],
            [__('admin.insights.inactive_lawyer_accounts'), $analytics['metrics']['lawyers']['inactive_accounts'], 'red'],
            [__('admin.insights.active_client_accounts'), $analytics['metrics']['clients']['active'], 'blue'],
            [__('admin.insights.inactive_client_accounts'), $analytics['metrics']['clients']['inactive'], 'red'],
        ] as [$label, $value, $color])
            <article class="admin-stat-card admin-period-stat">
                <span class="admin-stat-label">{{ $label }}</span>
                <strong>{{ number_format($value) }}</strong>
                <small>{{ $analytics['filters']['from'] }} — {{ $analytics['filters']['to'] }}</small>
            </article>
        @endforeach
        @foreach ([
            [__('admin.insights.registration_change'), $registrationGrowth],
            [__('admin.insights.booking_change'), $bookingGrowth],
        ] as [$label, $growth])
            <article class="admin-stat-card admin-period-stat">
                <span class="admin-stat-label">{{ $label }}</span>
                <strong>{{ $growth['change'] > 0 ? '+' : '' }}{{ number_format($growth['change']) }}</strong>
                <small>{{ __('admin.insights.previous_period') }}: {{ number_format($growth['previous']) }} · {{ __('admin.insights.period') }}: {{ number_format($growth['current']) }}</small>
                <span class="admin-trend-badge trend-{{ $growth['direction'] }}">{{ __('admin.insights.'.$growth['direction']) }}@if ($growth['percent'] !== null) · {{ number_format($growth['percent'], 1) }}%@endif</span>
            </article>
        @endforeach
        <article class="admin-stat-card admin-period-stat">
            <span class="admin-stat-label">{{ __('admin.insights.lawyer_client_ratio') }}</span>
            <strong>{{ $analytics['metrics']['lawyer_client_ratio'] !== null ? number_format($analytics['metrics']['lawyer_client_ratio'], 2).':1' : '—' }}</strong>
            <small>{{ __('admin.insights.lawyers_per_client') }}</small>
        </article>
    </section>
    <div class="admin-booking-status-strip">
        <span>{{ __('admin.insights.period_bookings') }}:</span>
        <span class="status-pending">{{ __('admin.statuses.pending') }} · {{ number_format($analytics['metrics']['bookings']['pending']) }}</span>
        <span class="status-accepted">{{ __('admin.statuses.accepted') }} · {{ number_format($analytics['metrics']['bookings']['accepted']) }}</span>
        <span class="status-completed">{{ __('admin.statuses.completed') }} · {{ number_format($analytics['metrics']['bookings']['completed']) }}</span>
        <span class="status-cancelled">{{ __('admin.statuses.cancelled') }}/{{ __('admin.statuses.declined') }} · {{ number_format($analytics['metrics']['bookings']['cancelled']) }}</span>
    </div>

    <section class="admin-chart-grid">
        <article class="admin-panel admin-chart-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.registration_growth') }}</span><h2>{{ __('admin.dashboard.new_user_accounts') }}</h2></div><span class="admin-chart-period">{{ $analytics['filters']['from'] }} — {{ $analytics['filters']['to'] }}</span></div>
            <div class="admin-bar-chart admin-chart-filtered" role="img" aria-label="{{ __('admin.dashboard.new_users_by_month') }}">
                @foreach ($registrationMonths as $month)
                    <div class="admin-chart-column">
                        <div class="admin-bar-pair">
                            <span class="admin-chart-bar admin-chart-bar-navy" style="height: {{ max(3, (int) round($month['users'] / $maxUsers * 100)) }}%" title="{{ $month['users'] }} {{ __('admin.dashboard.platform_users') }}"></span>
                            <span class="admin-chart-bar admin-chart-bar-gold" style="height: {{ max(3, (int) round($month['lawyers'] / $maxUsers * 100)) }}%" title="{{ $month['lawyers'] }} {{ __('admin.dashboard.lawyers') }}"></span>
                            <span class="admin-chart-bar admin-chart-bar-green" style="height: {{ max(3, (int) round($month['clients'] / $maxUsers * 100)) }}%" title="{{ $month['clients'] }} {{ __('admin.dashboard.clients') }}"></span>
                        </div><small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <div class="admin-chart-legend"><span><i class="legend-navy"></i> {{ __('admin.dashboard.platform_users') }}</span><span><i class="legend-gold"></i> {{ __('admin.dashboard.lawyers') }}</span><span><i class="legend-green"></i> {{ __('admin.dashboard.clients') }}</span></div>
        </article>
        <article class="admin-panel admin-chart-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.appointment_activity') }}</span><h2>{{ __('admin.dashboard.monthly_appointments') }}</h2></div><span class="admin-chart-period">{{ $analytics['filters']['from'] }} — {{ $analytics['filters']['to'] }}</span></div>
            <div class="admin-bar-chart admin-chart-filtered" role="img" aria-label="{{ __('admin.dashboard.appointments_by_month') }}">
                @foreach ($registrationMonths as $month)
                    <div class="admin-chart-column">
                        <div class="admin-bar-pair admin-bar-single"><span class="admin-chart-bar admin-chart-bar-navy" style="height: {{ max(3, (int) round($month['appointments'] / $maxAppointments * 100)) }}%" title="{{ $month['appointments'] }} {{ __('admin.dashboard.appointments') }}"></span></div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <div class="admin-chart-legend"><span><i class="legend-navy"></i> {{ __('admin.dashboard.appointments') }}</span><span class="admin-chart-subtext">{{ __('admin.dashboard.completed_overall', ['count' => number_format($stats['completed_appointments'])]) }}</span></div>
        </article>
        <article class="admin-panel admin-chart-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.platform_pulse') }}</span><h2>{{ __('admin.insights.monthly_active_clients') }}</h2></div><span class="admin-chart-period">{{ $analytics['filters']['from'] }} — {{ $analytics['filters']['to'] }}</span></div>
            <div class="admin-bar-chart admin-chart-filtered" role="img" aria-label="{{ __('admin.insights.monthly_active_clients') }}">
                @foreach ($registrationMonths as $month)
                    <div class="admin-chart-column">
                        <div class="admin-bar-pair admin-bar-single"><span class="admin-chart-bar admin-chart-bar-navy" style="height: {{ max(3, (int) round($month['active_clients'] / $maxActiveClients * 100)) }}%" title="{{ $month['active_clients'] }} {{ __('admin.dashboard.clients') }}"></span></div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <div class="admin-chart-legend"><span><i class="legend-navy"></i> {{ __('admin.insights.active_clients_period') }}</span></div>
        </article>
        <article class="admin-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.account_mix') }}</span><h2>{{ __('admin.dashboard.lawyers_vs_clients') }}</h2></div></div>
            <div class="admin-account-mix">
                <div><span>{{ __('admin.dashboard.lawyers') }}</span><strong>{{ number_format($stats['lawyers']) }}</strong><i style="width: {{ max(2, (int) round($stats['lawyers'] / $maxAccountType * 100)) }}%"></i></div>
                <div><span>{{ __('admin.dashboard.clients') }}</span><strong>{{ number_format($stats['clients']) }}</strong><i style="width: {{ max(2, (int) round($stats['clients'] / $maxAccountType * 100)) }}%"></i></div>
            </div>
        </article>
        <article class="admin-panel admin-specialization-chart">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.directory_mix') }}</span><h2>{{ __('admin.dashboard.lawyer_specializations') }}</h2></div></div>
            @forelse ($specializationCounts as $specialization)
                <div class="admin-distribution-row">
                    <span>{{ __('app.specialties.'.Illuminate\Support\Str::slug($specialization->specialization)) !== 'app.specialties.'.Illuminate\Support\Str::slug($specialization->specialization) ? __('app.specialties.'.Illuminate\Support\Str::slug($specialization->specialization)) : $specialization->specialization }}</span><strong>{{ $specialization->total }}</strong>
                    <div><i style="width: {{ max(3, (int) round($specialization->total / $maxSpecialization * 100)) }}%"></i></div>
                </div>
            @empty
                <div class="admin-empty-inline">{{ __('admin.dashboard.no_specializations') }}</div>
            @endforelse
        </article>
        <article class="admin-panel admin-activity-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.platform_pulse') }}</span><h2>{{ __('admin.dashboard.recent_activity') }}</h2></div>@if (auth()->user()->hasAdminPermission('reports'))<a href="{{ route('admin.activity.index') }}">{{ __('admin.dashboard.full_log') }}</a>@endif</div>
            <div class="admin-activity-list">
                @forelse ($recentActivity as $activity)
                    <div class="admin-activity-item"><span class="admin-activity-mark"></span><div><strong>{{ $activity['title'] }}</strong><p>{{ $activity['detail'] }}</p></div><time datetime="{{ $activity['created_at']->toIso8601String() }}">{{ $activity['created_at']->locale(app()->getLocale())->diffForHumans() }}</time></div>
                @empty
                    <div class="admin-empty-inline">{{ __('admin.dashboard.activity_empty') }}</div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="admin-chart-grid admin-insights-data-grid">
        <article class="admin-panel admin-specialization-chart">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.directory_mix') }}</span><h2>{{ __('admin.insights.specialization_supply') }}</h2></div></div>
            <div class="admin-insight-chart-legend"><span><i class="legend-navy"></i>{{ __('admin.insights.available_lawyers') }}</span><span><i class="legend-gold"></i>{{ __('admin.insights.requests') }}</span></div>
            @forelse ($requestedSpecializations as $item)
                <div class="admin-insight-breakdown-row">
                    <div class="admin-insight-breakdown-label"><strong>{{ $item['name'] }}</strong><span>{{ __('admin.insights.lawyer_profiles') }}: {{ $item['lawyers'] }} · {{ __('admin.insights.requests') }}: {{ $item['requests'] }} ({{ __('admin.insights.previous_requests') }}: {{ $item['previous_requests'] }})</span></div>
                    <div class="admin-insight-dual-track" aria-label="{{ $item['name'] }}: {{ $item['available_lawyers'] }} {{ __('admin.insights.available_lawyers') }}, {{ $item['requests'] }} {{ __('admin.insights.requests') }}">
                        <i class="insight-supply-bar" style="width: {{ max(3, (int) round($item['available_lawyers'] / $maxSupply * 100)) }}%" title="{{ __('admin.insights.available_lawyers') }}: {{ $item['available_lawyers'] }}"></i>
                        <i class="insight-demand-bar" style="width: {{ max(3, (int) round($item['requests'] / $maxDemand * 100)) }}%" title="{{ __('admin.insights.requests') }}: {{ $item['requests'] }}"></i>
                    </div>
                </div>
            @empty
                <div class="admin-empty-inline">{{ __('admin.insights.no_specializations') }}</div>
            @endforelse
        </article>
        <article class="admin-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.dashboard.directory_mix') }}</span><h2>{{ __('admin.insights.location_distribution') }}</h2></div></div>
            @php($maxLocation = max(1, (int) collect($analytics['locations'])->max('lawyers')))
            @forelse ($analytics['locations'] as $location)
                <div class="admin-distribution-row">
                    <span>{{ $location['name'] }}</span><strong>{{ $location['lawyers'] }}</strong>
                    <div><i style="width: {{ max(3, (int) round($location['lawyers'] / $maxLocation * 100)) }}%"></i></div>
                </div>
            @empty
                <div class="admin-empty-inline">{{ __('admin.insights.no_locations') }}</div>
            @endforelse
        </article>
    </section>

    <section class="admin-insights-interactive-grid" data-admin-insights
        data-insights-url="{{ route('admin.insights', $analytics['filters']) }}"
        data-chat-url="{{ route('admin.insights.chat') }}"
        data-from="{{ $analytics['filters']['from'] }}"
        data-to="{{ $analytics['filters']['to'] }}">
        <article class="admin-panel admin-ai-insights-panel">
            <div class="admin-panel-heading"><div><span>{{ __('admin.insights.insight_heading') }}</span><h2>{{ __('admin.insights.title') }}</h2></div></div>
            <div class="admin-ai-insights-content" data-insights-results aria-live="polite">
                <p class="admin-insights-loading" data-insights-loading>{{ __('admin.insights.insights_loading') }}</p>
                <div data-insight-list></div>
                <div data-recommendation-list></div>
                <p class="admin-insights-error" data-insights-error hidden></p>
            </div>
        </article>
        <article class="admin-panel admin-analytics-chat">
            <div class="admin-panel-heading"><div><span>{{ __('admin.insights.chat_title') }}</span><h2>{{ __('admin.insights.chat_title') }}</h2></div></div>
            <p class="admin-chat-intro">{{ __('admin.insights.chat_intro') }}</p>
            <div class="admin-chat-examples" data-chat-examples></div>
            <div class="admin-analytics-chat-messages" data-chat-messages aria-live="polite">
                <p class="admin-chat-welcome">{{ __('admin.insights.chat_welcome') }}</p>
            </div>
            <form class="admin-analytics-chat-form" data-insights-chat-form>
                <label class="sr-only" for="analytics-question">{{ __('admin.insights.chat_title') }}</label>
                <textarea id="analytics-question" name="question" rows="2" maxlength="500" placeholder="{{ __('admin.insights.chat_placeholder') }}" required></textarea>
                <button class="admin-button" type="submit" data-chat-submit>{{ __('admin.insights.chat_send') }}</button>
                <span class="admin-chat-loading" data-chat-loading hidden role="status">{{ __('admin.insights.chat_thinking') }}</span>
            </form>
            <p class="admin-insights-error" data-chat-error hidden role="alert"></p>
        </article>
        <script type="application/json" data-insights-copy>@json($insightsUiCopy, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
    </section>

    <section class="admin-panel admin-assistant-panel" data-admin-assistant
        data-ask-url="{{ route('admin.assistant.ask') }}"
        data-confirm-url="{{ route('admin.assistant.confirm') }}"
        data-discard-url="{{ route('admin.assistant.discard') }}">
        <div class="admin-panel-heading">
            <div><span>{{ __('admin.assistant.title') }}</span><h2>{{ __('admin.assistant.title') }}</h2></div>
            <button type="button" class="admin-button admin-button-outline" data-assistant-clear>{{ __('admin.assistant.clear') }}</button>
        </div>
        <p class="admin-chat-intro">{{ __('admin.assistant.intro') }}</p>
        <div class="admin-chat-examples" data-assistant-examples></div>
        <div class="admin-assistant-messages" data-assistant-messages aria-live="polite">
            <p class="admin-chat-welcome" data-assistant-welcome>{{ __('admin.assistant.welcome') }}</p>
        </div>
        <p class="admin-insights-error" data-assistant-error hidden role="alert"></p>
        <form class="admin-analytics-chat-form" data-admin-assistant-chat>
            <label class="sr-only" for="admin-assistant-question">{{ __('admin.assistant.title') }}</label>
            <textarea id="admin-assistant-question" name="question" rows="2" maxlength="500" placeholder="{{ __('admin.assistant.placeholder') }}" required></textarea>
            <button class="admin-button" type="submit" data-assistant-submit>{{ __('admin.assistant.send') }}</button>
            <span class="admin-chat-loading" data-assistant-loading hidden role="status">{{ __('admin.assistant.loading') }}</span>
        </form>
        <script type="application/json" data-assistant-copy>@json($adminAssistantUiCopy, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
    </section>
@endsection
