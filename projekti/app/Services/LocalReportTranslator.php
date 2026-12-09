<?php

namespace App\Services;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ProcessStartFailedException;

class LocalReportTranslator
{
    public function translate(array $texts, string $sourceLanguage, string $targetLanguage): array
    {
        $python = (string) config('document-analysis.translation.python');
        $command = [$python];
        if (PHP_OS_FAMILY === 'Windows' && strtolower(basename($python, '.exe')) === 'py') {
            $command[] = '-3';
        }
        $command[] = base_path('scripts'.DIRECTORY_SEPARATOR.'translate_report.py');
        $environment = array_filter([
            'APPDATA' => config('document-analysis.translation.appdata'),
            'USERPROFILE' => config('document-analysis.translation.userprofile'),
            'SYSTEMROOT' => config('document-analysis.translation.systemroot'),
        ], fn ($value) => is_string($value) && $value !== '');

        try {
            $result = Process::timeout(max(5, (int) config('document-analysis.translation.timeout', 90)))
                ->env($environment)
                ->input(json_encode([
                    'source_language' => $sourceLanguage,
                    'target_language' => $targetLanguage,
                    'texts' => $texts,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))
                ->run($command);
        } catch (ProcessStartFailedException|ProcessTimedOutException $exception) {
            Log::warning('Offline legal report translation could not be started or completed.', [
                'exception' => $exception::class,
                'text_count' => count($texts),
            ]);
            throw new DocumentAnalysisException(
                'The offline translation engine could not be started or completed.',
                previous: $exception,
                userMessageKey: 'app.document_analyzer.translation_runtime_unavailable',
            );
        }

        if (! $result->successful()) {
            Log::warning('Offline legal report translation process failed.', [
                'exit_code' => $result->exitCode(),
                'error_length' => strlen($result->errorOutput()),
                'text_count' => count($texts),
            ]);
            throw new DocumentAnalysisException(
                'The offline translation engine returned an error.',
                userMessageKey: 'app.document_analyzer.translation_runtime_unavailable',
            );
        }

        try {
            $decoded = json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            Log::warning('Offline legal report translation returned invalid JSON.', [
                'output_length' => strlen($result->output()),
                'text_count' => count($texts),
            ]);
            throw new DocumentAnalysisException(
                'The offline translation engine returned unreadable data.',
                previous: $exception,
                userMessageKey: 'app.document_analyzer.translation_error',
            );
        }

        $translations = is_array($decoded) ? ($decoded['translations'] ?? null) : null;
        if (! is_array($translations)) {
            throw new DocumentAnalysisException(
                'The offline translation engine returned incomplete data.',
                userMessageKey: 'app.document_analyzer.translation_error',
            );
        }

        $translatedById = [];
        foreach ($translations as $item) {
            if (
                ! is_array($item)
                || ! is_string($item['id'] ?? null)
                || ! is_string($item['text'] ?? null)
                || trim($item['text']) === ''
                || array_key_exists($item['id'], $translatedById)
            ) {
                throw new DocumentAnalysisException(
                    'The offline translation engine returned incomplete data.',
                    userMessageKey: 'app.document_analyzer.translation_error',
                );
            }
            $translatedById[$item['id']] = trim($item['text']);
        }

        $expectedIds = array_column($texts, 'id');
        if (
            count($translatedById) !== count($expectedIds)
            || array_diff($expectedIds, array_keys($translatedById)) !== []
        ) {
            throw new DocumentAnalysisException(
                'The offline translation engine returned incomplete data.',
                userMessageKey: 'app.document_analyzer.translation_error',
            );
        }

        return $translatedById;
    }
}
