@extends('layouts.app')

@section('title', __('app.dashboard') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.dashboard') }}</p>
        <h1>{{ __('app.dashboard') }}<em>.</em></h1>
        <p>{{ __('app.auth.welcome_back') }}</p>
    </div>
</section>

<section class="section">
    <div class="container dashboard-grid">
        <div class="dashboard-card">
            <div class="dashboard-card-heading">
                <div>
                    <p class="eyebrow">{{ __('app.saved_lawyers') }}</p>
                    <h2>{{ __('app.saved_lawyers') }}</h2>
                </div>
                <a class="button button-outline button-small" href="{{ route('lawyers.saved') }}">{{ __('app.saved_lawyers') }}</a>
            </div>

            @forelse ($savedLawyers as $lawyer)
                <article class="consultation-item">
                    <div>
                        <strong>{{ $lawyer->name }}</strong>
                        <span>{{ __('app.specialties.' . Illuminate\Support\Str::slug($lawyer->specialization)) }} · {{ $lawyer->city }}</span>
                    </div>
                    <p>{{ $lawyer->summary }}</p>
                    <div class="inline-actions">
                        <a class="text-link" href="{{ route('lawyers.show', $lawyer) }}">{{ __('app.directory.view_profile') }}</a>
                    </div>
                </article>
            @empty
                <p>{{ __('app.directory.empty_message') }}</p>
            @endforelse
        </div>

        <div class="dashboard-card">
            <div class="dashboard-card-heading">
                <div>
                    <p class="eyebrow">{{ __('app.questionnaire.title') }}</p>
                    <h2>{{ __('app.questionnaire.recommendations') }}</h2>
                </div>
                <a class="button button-outline button-small" href="{{ route('questionnaire') }}">{{ __('app.questionnaire.title') }}</a>
            </div>
            <ul class="dashboard-list">
                @foreach ($recommendations as $recommendation)
                    <li>{{ $recommendation['label'] }}</li>
                @endforeach
            </ul>
        </div>

        <div class="dashboard-card">
            <div class="dashboard-card-heading">
                <div>
                    <p class="eyebrow">{{ __('app.document_analyzer.title') }}</p>
                    <h2>{{ __('app.document_analyzer.title') }}</h2>
                </div>
                <a class="button button-outline button-small" href="{{ route('document-analyzer') }}">{{ __('app.document_analyzer.analyze') }}</a>
            </div>
            <p>{{ __('app.document_analyzer.intro') }}</p>
        </div>

        <div class="dashboard-card dashboard-span-2">
            <div class="dashboard-card-heading">
                <div>
                    <p class="eyebrow">{{ __('app.home') }}</p>
                    <h2>{{ __('app.questionnaire.saved') }}</h2>
                </div>
                <a class="button button-gold button-small" href="{{ route('lawyers.index') }}">{{ __('app.find_lawyer') }}</a>
            </div>

            @forelse ($recentRequests as $request)
                <article class="consultation-item">
                    <div>
                        <strong>{{ $request->lawyer->name ?? __('app.find_lawyer') }}</strong>
                        <span>{{ __('app.consultation_status.' . $request->status) }} · {{ $request->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</span>
                    </div>
                    @if ($request->appointment_at)
                        <p><strong>{{ __('app.ui.preferred_appointment_time') }}:</strong> {{ $request->appointment_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i') }} · {{ $request->status === 'accepted' ? __('app.ui.appointment_confirmed') : __('app.ui.awaiting_confirmation') }}</p>
                    @endif
                    <p>{{ $request->message }}</p>
                    <div class="inline-actions">
                        <a class="text-link" href="{{ route('consultations.messages', $request) }}">{{ __('app.client_nav.messages') }} →</a>
                        @if ($request->status === 'completed' && ! $request->review)
                            <a class="text-link" href="{{ route('lawyers.show', $request->lawyer) }}#reviews">{{ __('app.ui.rate_lawyer') }} →</a>
                        @endif
                    </div>
                    @if ($request->status === 'completed' && ! $request->review)
                        <form class="review-form review-form-compact" method="POST" action="{{ route('consultations.review.store', $request) }}">
                            @csrf
                            <label class="field-label" for="rating-{{ $request->id }}">{{ __('app.ui.your_rating') }}</label>
                            <select class="form-control" id="rating-{{ $request->id }}" name="rating" required>
                                <option value="">{{ __('app.ui.choose_rating') }}</option>
                                @foreach (range(5, 1) as $rating)
                                    <option value="{{ $rating }}">{{ $rating }} / 5</option>
                                @endforeach
                            </select>
                            <label class="field-label" for="comment-{{ $request->id }}">{{ __('app.ui.rating_comment') }}</label>
                            <textarea class="form-control" id="comment-{{ $request->id }}" name="comment" rows="2" maxlength="2000"></textarea>
                            <button class="button button-outline button-small" type="submit">{{ __('app.ui.submit_review') }}</button>
                        </form>
                    @elseif ($request->review)
                        <p>{{ __('app.ui.review_already_left') }} · {{ $request->review->rating }} / 5</p>
                    @endif
                </article>
            @empty
                <p>{{ __('app.ui.no_consultations') }}</p>
            @endforelse
        </div>
        <div class="dashboard-card">
            <div class="dashboard-card-heading"><div><p class="eyebrow">{{ __('app.client_nav.messages') }}</p><h2>{{ __('app.ui.your_conversations') }}</h2></div><a class="button button-outline button-small" href="{{ route('client.messages') }}">{{ __('app.ui.open_messages') }}</a></div>
            <p>{{ __('app.ui.conversation_intro') }}</p>
        </div>
    </div>
</section>
@endsection
