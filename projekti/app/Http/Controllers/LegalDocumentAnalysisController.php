<?php

namespace App\Http\Controllers;

use App\Services\DocumentAnalysisException;
use App\Services\LegalDocumentAnalyzer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LegalDocumentAnalysisController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeClient($request);

        $analyses = $request->user()->legalDocumentAnalyses()->latest()->take(20)->get();
        $selectedId = filter_var($request->query('analysis'), FILTER_VALIDATE_INT);
        $selectedAnalysis = $selectedId
            ? $request->user()->legalDocumentAnalyses()->findOrFail($selectedId)
            : null;
        $report = null;
        $reportLocale = app()->getLocale();
        if ($selectedAnalysis) {
            $storedReport = $selectedAnalysis->analysis;
            $translations = is_array($storedReport['translations'] ?? null) ? $storedReport['translations'] : [];
            $sourceLocale = $storedReport['locale'] ?? null;
            $requestedLocale = $request->query('report_locale', app()->getLocale());
            $requestedLocale = is_string($requestedLocale) && in_array($requestedLocale, ['en', 'sq'], true)
                ? $requestedLocale
                : app()->getLocale();
            $reportLocale = $requestedLocale;
            if (
                $requestedLocale !== $sourceLocale
                && ! isset($translations[$requestedLocale])
                && in_array($sourceLocale, ['en', 'sq'], true)
            ) {
                $reportLocale = $sourceLocale;
            }
            $report = $translations[$reportLocale] ?? $storedReport;
        }

        return view('account.document-analyzer', compact('analyses', 'selectedAnalysis', 'report', 'reportLocale'));
    }

    public function analyze(Request $request, LegalDocumentAnalyzer $analyzer): RedirectResponse
    {
        $this->authorizeClient($request);

        $data = $request->validate([
            'document' => ['required', 'file', 'max:10240', 'mimes:pdf,docx', 'extensions:pdf,docx'],
            'consent' => ['accepted'],
        ]);

        $locale = app()->getLocale();
        $this->allowAiRequestTime($locale === 'sq' ? 2 : 1);

        try {
            $analysis = $analyzer->analyze($data['document'], $locale);
        } catch (DocumentAnalysisException $exception) {
            Log::warning('Legal document analysis was not completed.', ['reason' => $exception->getMessage()]);

            return back()->withErrors([
                'document' => $exception->userMessageKey
                    ? __($exception->userMessageKey)
                    : __('app.document_analyzer.analysis_error'),
            ])->withInput();
        }

        $specializationId = $analysis['primary_specialization']['id'];
        $sourceName = basename(str_replace('\\', '/', $data['document']->getClientOriginalName()));
        $savedAnalysis = $request->user()->legalDocumentAnalyses()->create([
            'specialization_id' => $specializationId,
            'source_filename' => Str::limit($sourceName, 255, ''),
            'analysis' => $analysis,
        ]);

        return redirect()->route('document-analyzer', ['analysis' => $savedAnalysis->id])
            ->with('status', __('app.document_analyzer.saved'));
    }

    public function translate(Request $request, int $analysis, LegalDocumentAnalyzer $analyzer): RedirectResponse
    {
        $this->authorizeClient($request);
        $data = $request->validate([
            'locale' => ['required', 'in:en,sq'],
        ]);
        $record = $request->user()->legalDocumentAnalyses()->findOrFail($analysis);
        $storedReport = $record->analysis;
        $translations = is_array($storedReport['translations'] ?? null) ? $storedReport['translations'] : [];
        $sourceLocale = $storedReport['locale'] ?? null;

        $needsTranslation = ! isset($translations[$data['locale']])
            && (
                $data['locale'] !== $sourceLocale
                || ($data['locale'] === 'sq' && ! isset($translations['en']))
            );

        if ($needsTranslation) {
            $this->allowAiRequestTime();
            try {
                $translated = $analyzer->translateReport($storedReport, $data['locale']);
            } catch (DocumentAnalysisException $exception) {
                Log::warning('Legal document report translation was not completed.', [
                    'analysis_id' => $record->id,
                    'reason' => $exception->getMessage(),
                ]);

                return back()->withErrors([
                    'translation' => $exception->userMessageKey
                        ? __($exception->userMessageKey)
                        : __('app.document_analyzer.translation_error'),
                ]);
            }

            $record->refresh();
            $latestReport = $record->analysis;
            $latestReport['translations'] = is_array($latestReport['translations'] ?? null)
                ? $latestReport['translations']
                : [];
            $latestReport['translations'][$data['locale']] = $translated;
            $record->analysis = $latestReport;
            $record->save();
        }

        return redirect()->route('document-analyzer', [
            'analysis' => $record->id,
            'report_locale' => $data['locale'],
        ]);
    }

    public function destroy(Request $request, int $analysis): RedirectResponse
    {
        $this->authorizeClient($request);
        $record = $request->user()->legalDocumentAnalyses()->findOrFail($analysis);
        $record->delete();

        return redirect()->route('document-analyzer')
            ->with('status', __('app.document_analyzer.deleted'));
    }

    private function authorizeClient(Request $request): void
    {
        abort_unless($request->user()?->role === 'client', 403);
    }

    private function allowAiRequestTime(int $requestCount = 1): void
    {
        $aiTimeout = config('document-analysis.provider') === 'ollama'
            ? max(30, (int) config('document-analysis.ollama.timeout', 240))
            : 60;
        set_time_limit(($aiTimeout * max(1, $requestCount)) + 60);
    }
}
