<div class="ai-chat-widget" data-ai-chat data-message-url="{{ route('ai-assistant.message') }}" data-reset-url="{{ route('ai-assistant.reset') }}">
    @php
        $aiChatConfig = [
        'text' => [
            'recommended' => __('app.chat.recommended'),
            'confidence' => __('app.chat.confidence'),
            'summary' => __('app.chat.summary'),
            'reason' => __('app.chat.reason'),
            'other' => __('app.chat.other'),
            'lawyers' => __('app.chat.lawyers'),
            'viewProfile' => __('app.chat.view_profile'),
            'experience' => __('app.chat.experience'),
            'noLawyers' => __('app.chat.no_lawyers'),
            'urgent' => __('app.chat.urgent'),
            'error' => __('app.chat.error'),
            'typing' => __('app.chat.typing'),
            'welcome' => __('app.chat.welcome'),
        ],
        'specialties' => [
            'Administrative Law' => __('app.specialties.administrative-law'),
            'Business and Corporate Law' => __('app.specialties.business-and-corporate-law'),
            'Civil Disputes' => __('app.specialties.civil-disputes'),
            'Contract Law' => __('app.specialties.contract-law'),
            'Criminal Law' => __('app.specialties.criminal-law'),
            'Employment and Labor Law' => __('app.specialties.employment-and-labor-law'),
            'Family and Divorce Law' => __('app.specialties.family-and-divorce-law'),
            'Immigration Law' => __('app.specialties.immigration-law'),
            'Inheritance and Estate Law' => __('app.specialties.inheritance-and-estate-law'),
            'Personal Injury Law' => __('app.specialties.personal-injury-law'),
            'Property and Real Estate Law' => __('app.specialties.property-and-real-estate-law'),
        ],
        ];
    @endphp
    <script type="application/json" data-ai-chat-config>@json($aiChatConfig)</script>
    <button class="ai-chat-launcher" type="button" aria-label="{{ __('app.chat.open') }}" aria-expanded="false" aria-controls="ai-chat-panel" data-ai-chat-launcher>
        <span class="ai-chat-launcher-icon" aria-hidden="true">⚖</span>
        <span class="ai-chat-launcher-label">{{ __('app.chat.launch') }}</span>
    </button>

    <section class="ai-chat-panel" id="ai-chat-panel" aria-label="{{ __('app.chat.title') }}" aria-hidden="true" data-ai-chat-panel>
        <header class="ai-chat-header">
            <div class="ai-chat-brand">
                <span class="ai-chat-avatar" aria-hidden="true">C</span>
                <div>
                    <strong>{{ __('app.chat.title') }}</strong>
                    <span>{{ __('app.chat.online') }}</span>
                </div>
            </div>
            <div class="ai-chat-header-actions">
                <button type="button" title="{{ __('app.chat.new_chat') }}" aria-label="{{ __('app.chat.new_chat') }}" data-ai-chat-reset>↻</button>
                <button type="button" title="{{ __('app.chat.close') }}" aria-label="{{ __('app.chat.close') }}" data-ai-chat-close>×</button>
            </div>
        </header>

        <div class="ai-chat-messages" data-ai-chat-messages aria-live="polite">
            <div class="ai-chat-message ai">
                <div class="ai-chat-bubble">{{ __('app.chat.welcome') }}</div>
            </div>
            <div class="ai-chat-suggestions" data-ai-chat-suggestions>
                <button type="button" data-ai-chat-example>{{ __('app.chat.example_1') }}</button>
                <button type="button" data-ai-chat-example>{{ __('app.chat.example_2') }}</button>
                <button type="button" data-ai-chat-example>{{ __('app.chat.example_3') }}</button>
            </div>
        </div>

        <form class="ai-chat-form" data-ai-chat-form>
            <label class="sr-only" for="ai-chat-input">{{ __('app.chat.placeholder') }}</label>
            <textarea id="ai-chat-input" rows="1" maxlength="2000" placeholder="{{ __('app.chat.placeholder') }}" required data-ai-chat-input></textarea>
            <button type="submit" aria-label="{{ __('app.chat.send') }}" data-ai-chat-send>
                <span aria-hidden="true">→</span>
            </button>
        </form>
        <p class="ai-chat-disclaimer">{{ __('app.chat.disclaimer') }}</p>
    </section>
</div>
