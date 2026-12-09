@extends('layouts.app')

@section('title', __('app.document_analyzer.title') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.document_analyzer.title') }}</p>
        <h1>{{ __('app.document_analyzer.title') }}<em>.</em></h1>
        <p>{{ __('app.document_analyzer.intro') }}</p>
    </div>
</section>

<section class="section document-analyzer-section">
    <div class="container document-analyzer-layout">
        <div>
            <form class="document-upload-card" method="POST" action="{{ route('document-analyzer.analyze') }}" enctype="multipart/form-data" data-document-analyzer>
                @csrf
                <h2>{{ __('app.document_analyzer.upload_title') }}</h2>
                <label class="document-drop-zone" for="legal-document">
                    <span class="document-upload-icon" aria-hidden="true">⇧</span>
                    <strong>{{ __('app.document_analyzer.upload_hint') }}</strong>
                    <span class="button button-outline button-small">{{ __('app.document_analyzer.choose_file') }}</span>
                    <input class="sr-only" id="legal-document" name="document" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required data-document-file>
                </label>
                @error('document')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                @error('consent')<p class="field-error" role="alert">{{ $message }}</p>@enderror

                <div class="document-preview" hidden data-document-preview>
                    <div class="document-preview-heading">
                        <strong>{{ __('app.document_analyzer.preview') }}</strong>
                        <span data-document-name></span>
                    </div>
                    <iframe title="{{ __('app.document_analyzer.preview') }}" hidden data-document-pdf-preview></iframe>
                    <pre hidden data-document-text-preview></pre>
                    <p class="document-preview-error" hidden data-document-preview-error>{{ __('app.document_analyzer.preview_unavailable') }}</p>
                </div>

                <label class="document-consent">
                    <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                    <span>{{ config('document-analysis.provider') === 'ollama' ? __('app.document_analyzer.consent_local') : __('app.document_analyzer.consent') }}</span>
                </label>
                <button class="button button-gold document-analyze-button" type="submit" data-document-submit>{{ __('app.document_analyzer.analyze') }} <span aria-hidden="true">→</span></button>
                <div class="document-loading" hidden data-document-loading role="status">
                    <span class="document-spinner" aria-hidden="true"></span>
                    <span>{{ __('app.document_analyzer.processing') }}</span>
                </div>
            </form>

            @if ($selectedAnalysis)
                @error('translation')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                @error('locale')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                <article class="document-report" id="document-report">
                    <div class="document-report-header">
                        <div>
                            <p class="eyebrow">{{ __('app.document_analyzer.document_overview') }}</p>
                            <h2>{{ $selectedAnalysis->source_filename }}</h2>
                            <span>{{ $selectedAnalysis->created_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }}</span>
                        </div>
                        <div class="document-report-actions no-print">
                            <form class="document-report-language" method="POST" action="{{ route('document-analyzer.translate', $selectedAnalysis->id) }}" data-report-translation>
                                @csrf
                                <label class="sr-only" for="document-report-language">{{ __('app.document_analyzer.result_language') }}</label>
                                <select id="document-report-language" name="locale" aria-label="{{ __('app.document_analyzer.result_language') }}">
                                    <option value="sq" @selected($reportLocale === 'sq')>Shqip</option>
                                    <option value="en" @selected($reportLocale === 'en')>English</option>
                                </select>
                                <button class="button button-outline button-small" type="submit">{{ __('app.document_analyzer.change_language') }}</button>
                                <span hidden data-report-translation-loading role="status">{{ __('app.document_analyzer.translating') }}</span>
                            </form>
                            <button class="button button-outline button-small" type="button" data-document-download>{{ __('app.document_analyzer.download') }}</button>
                            <button class="button button-outline button-small" type="button" onclick="window.print()">{{ __('app.document_analyzer.print') }}</button>
                            <a class="text-link" href="#legal-document">{{ __('app.document_analyzer.analyze_another') }}</a>
                        </div>
                    </div>

                    <section class="document-report-section document-overview-grid">
                        <div><h3>{{ __('app.document_analyzer.document_type') }}</h3><p>{{ $report['document_type'] ?? __('app.document_analyzer.not_specified') }}</p></div>
                        <div><h3>{{ __('app.document_analyzer.jurisdiction') }}</h3><p>{{ $report['jurisdiction'] ?? __('app.document_analyzer.not_specified') }}</p></div>
                        <div class="document-report-wide"><h3>{{ __('app.document_analyzer.description') }}</h3><p>{{ $report['description'] ?? __('app.document_analyzer.not_specified') }}</p></div>
                        <div class="document-report-wide"><h3>{{ __('app.document_analyzer.main_purpose') }}</h3><p>{{ $report['main_purpose'] ?? __('app.document_analyzer.not_specified') }}</p></div>
                        <div class="document-report-wide document-summary"><h3>{{ __('app.document_analyzer.summary') }}</h3><p>{{ $report['summary'] ?? __('app.document_analyzer.not_specified') }}</p></div>
                    </section>

                    <section class="document-report-section">
                        <h3>{{ __('app.document_analyzer.important_information') }}</h3>
                        @foreach ([
                            'obligations' => 'obligations',
                            'important_dates' => 'important_dates',
                            'financial_conditions' => 'financial_conditions',
                            'rights_and_responsibilities' => 'rights_and_responsibilities',
                        ] as $key => $label)
                            <div class="document-report-list">
                                <h4>{{ __('app.document_analyzer.'.$label) }}</h4>
                                @forelse (($report[$key] ?? []) as $item)
                                    <article>
                                        @foreach ($item as $field => $value)
                                            @if ($value)
                                                <p>
                                                    @if ($field === 'reference')<strong>{{ __('app.document_analyzer.reference') }}:</strong> @endif
                                                    {{ $value }}
                                                </p>
                                            @endif
                                        @endforeach
                                    </article>
                                @empty
                                    <p class="document-muted">{{ __('app.document_analyzer.no_items') }}</p>
                                @endforelse
                            </div>
                        @endforeach
                    </section>

                    <section class="document-report-section">
                        <h3>{{ __('app.document_analyzer.potential_concerns') }}</h3>
                        @forelse (($report['potential_concerns'] ?? []) as $concern)
                            <article class="document-concern">
                                <p><strong>{{ $concern['issue'] ?? '' }}</strong></p>
                                @if (!empty($concern['why_review']))<p>{{ $concern['why_review'] }}</p>@endif
                                @if (!empty($concern['reference']))<p><strong>{{ __('app.document_analyzer.reference') }}:</strong> {{ $concern['reference'] }}</p>@endif
                            </article>
                        @empty
                            <p class="document-muted">{{ __('app.document_analyzer.no_items') }}</p>
                        @endforelse
                    </section>

                    <section class="document-report-section">
                        <h3>{{ __('app.document_analyzer.terminology') }}</h3>
                        @forelse (($report['terminology'] ?? []) as $term)
                            <article class="document-term">
                                <p><strong>{{ $term['term'] ?? '' }}</strong> — {{ $term['explanation'] ?? '' }}</p>
                                @if (!empty($term['reference']))<p><strong>{{ __('app.document_analyzer.reference') }}:</strong> {{ $term['reference'] }}</p>@endif
                            </article>
                        @empty
                            <p class="document-muted">{{ __('app.document_analyzer.no_items') }}</p>
                        @endforelse
                    </section>

                    <section class="document-report-section">
                        <h3>{{ __('app.document_analyzer.lawyer_questions') }}</h3>
                        @forelse (($report['lawyer_questions'] ?? []) as $question)
                            <p class="document-question">{{ $question }}</p>
                        @empty
                            <p class="document-muted">{{ __('app.document_analyzer.no_items') }}</p>
                        @endforelse
                    </section>

                    <section class="document-recommendation">
                        <div>
                            <p class="eyebrow">{{ __('app.document_analyzer.recommended_specialization') }}</p>
                            <h3>{{ __('app.specialties.'.Illuminate\Support\Str::slug($report['primary_specialization']['name'] ?? '')) }}</h3>
                            <span>{{ __('app.document_analyzer.confidence') }}: {{ __('app.document_analyzer.confidence_'.($report['confidence'] ?? 'low')) }}</span>
                            @if (!empty($report['other_specializations']))
                                <p>{{ __('app.document_analyzer.other_specializations') }}:
                                    @foreach ($report['other_specializations'] as $other)
                                        {{ __('app.specialties.'.Illuminate\Support\Str::slug($other['name'])) }}@if (! $loop->last), @endif
                                    @endforeach
                                </p>
                            @endif
                        </div>
                        <a class="button button-dark" href="{{ route('lawyers.index', ['specialization' => $report['primary_specialization']['name'] ?? '']) }}">{{ __('app.document_analyzer.find_lawyers') }} <span aria-hidden="true">→</span></a>
                    </section>

                    <p class="document-disclaimer">{{ __('app.document_analyzer.disclaimer') }}</p>
                    <form class="document-delete-form no-print" method="POST" action="{{ route('document-analyzer.destroy', $selectedAnalysis->id) }}" onsubmit="return confirm(@js(__('app.document_analyzer.delete_confirm')))">
                        @csrf
                        @method('DELETE')
                        <button class="admin-danger-link" type="submit">{{ __('app.document_analyzer.delete') }}</button>
                    </form>
                </article>
            @endif
        </div>

        <aside class="document-analyzer-aside">
            <article class="dashboard-card">
                <p class="eyebrow">{{ __('app.document_analyzer.privacy_title') }}</p>
                <p>{{ config('document-analysis.provider') === 'ollama' ? __('app.document_analyzer.privacy_copy_local') : __('app.document_analyzer.privacy_copy') }}</p>
            </article>
            <article class="dashboard-card document-history">
                <h2>{{ __('app.document_analyzer.saved_analyses') }}</h2>
                @forelse ($analyses as $analysis)
                    <div class="document-history-item">
                        <a href="{{ route('document-analyzer', ['analysis' => $analysis->id]) }}">
                            <strong>{{ $analysis->source_filename }}</strong>
                            <span>{{ $analysis->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                        </a>
                        <span>{{ $analysis->analysis['document_type'] ?? '' }}</span>
                    </div>
                @empty
                    <p>{{ __('app.document_analyzer.no_analyses') }}</p>
                @endforelse
            </article>
        </aside>
    </div>
</section>
@endsection
