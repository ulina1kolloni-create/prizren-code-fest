<?php

namespace App\Services;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\ExecutableFinder;

class LocalPdfOcr
{
    public function extract(string $pdfPath, int $pageCount): string
    {
        $maxPages = max(1, (int) config('document-analysis.ocr.max_pages', 20));
        if ($pageCount < 1 || $pageCount > $maxPages) {
            throw new DocumentAnalysisException(
                'Scanned PDF exceeds the configured OCR page limit.',
                userMessageKey: 'app.document_analyzer.ocr_page_limit',
            );
        }

        $renderer = $this->findExecutable((string) config('document-analysis.ocr.pdftoppm', 'pdftoppm'));
        $recognizer = $this->findExecutable((string) config('document-analysis.ocr.tesseract', 'tesseract'));
        if (! $renderer || ! $recognizer) {
            throw new DocumentAnalysisException(
                'Poppler and Tesseract must be installed to process scanned PDFs.',
                userMessageKey: 'app.document_analyzer.ocr_unavailable',
            );
        }

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'legal-document-ocr-'.Str::random(20);
        if (! mkdir($directory, 0700)) {
            throw new DocumentAnalysisException(
                'A temporary OCR directory could not be created.',
                userMessageKey: 'app.document_analyzer.ocr_failed',
            );
        }

        $recognizedPages = [];
        try {
            for ($page = 1; $page <= $pageCount; $page++) {
                $recognizedPages[] = '[Page '.$page.'] '.$this->recognizePage($pdfPath, $page, $directory, $renderer, $recognizer);
            }
        } finally {
            $this->removeTemporaryFiles($directory);
        }

        return implode("\n\n", $recognizedPages);
    }

    private function recognizePage(string $pdfPath, int $page, string $directory, string $renderer, string $recognizer): string
    {
        $prefix = $directory.DIRECTORY_SEPARATOR.'page';
        $imagePath = $prefix.'.png';
        $timeout = max(1, (int) config('document-analysis.ocr.timeout', 20));

        try {
            $render = Process::timeout($timeout)->run([
                $renderer,
                '-f', (string) $page,
                '-l', (string) $page,
                '-singlefile',
                '-png',
                '-r', (string) max(72, (int) config('document-analysis.ocr.dpi', 150)),
                $pdfPath,
                $prefix,
            ]);
        } catch (ProcessStartFailedException|ProcessTimedOutException $exception) {
            Log::warning('Local PDF OCR tools are unavailable.', ['exception' => $exception::class]);
            throw new DocumentAnalysisException(
                'PDF rendering for OCR could not be started.',
                previous: $exception,
                userMessageKey: 'app.document_analyzer.ocr_unavailable',
            );
        }

        if (! $render->successful() || ! is_file($imagePath) || filesize($imagePath) > 25_000_000) {
            Log::warning('Local PDF page rendering for OCR failed.', ['page' => $page, 'exit_code' => $render->exitCode()]);
            throw new DocumentAnalysisException(
                'A scanned PDF page could not be rendered for OCR.',
                userMessageKey: 'app.document_analyzer.ocr_failed',
            );
        }

        try {
            $command = [
                $recognizer,
                $imagePath,
                'stdout',
                '-l', (string) config('document-analysis.ocr.languages', 'eng+sqi'),
                '--psm', '3',
            ];
            $tessdataDirectory = config('document-analysis.ocr.tessdata_dir');
            if (is_string($tessdataDirectory) && $tessdataDirectory !== '') {
                $command = [...$command, '--tessdata-dir', $tessdataDirectory];
            }
            $recognition = Process::timeout($timeout)->run($command);
        } catch (ProcessStartFailedException|ProcessTimedOutException $exception) {
            Log::warning('Local PDF OCR tools are unavailable.', ['exception' => $exception::class]);
            throw new DocumentAnalysisException(
                'Text recognition for a scanned PDF could not be started.',
                previous: $exception,
                userMessageKey: 'app.document_analyzer.ocr_unavailable',
            );
        }

        if (! $recognition->successful()) {
            Log::warning('Local OCR could not read a scanned PDF page.', ['page' => $page, 'exit_code' => $recognition->exitCode()]);
            throw new DocumentAnalysisException(
                'Text recognition for a scanned PDF page failed.',
                userMessageKey: 'app.document_analyzer.ocr_failed',
            );
        }

        return trim(mb_substr($recognition->output(), 0, 100_000));
    }

    private function removeTemporaryFiles(string $directory): void
    {
        $imagePath = $directory.DIRECTORY_SEPARATOR.'page.png';
        if (is_file($imagePath) && ! unlink($imagePath)) {
            Log::warning('Temporary OCR image cleanup failed.');
        }
        if (is_dir($directory) && ! rmdir($directory)) {
            Log::warning('Temporary OCR directory cleanup failed.');
        }
    }

    private function findExecutable(string $binary): ?string
    {
        return is_file($binary) ? $binary : (new ExecutableFinder)->find($binary);
    }
}
