<?php

return [
    'provider' => env('DOCUMENT_ANALYZER_PROVIDER', 'openai'),
    'ollama' => [
        'url' => env('DOCUMENT_OLLAMA_URL', 'http://127.0.0.1:11434/api/chat'),
        'model' => env('DOCUMENT_OLLAMA_MODEL', 'qwen3:1.7b'),
        'timeout' => (int) env('DOCUMENT_OLLAMA_TIMEOUT', 240),
        'context_tokens' => (int) env('DOCUMENT_OLLAMA_CONTEXT', 8192),
    ],
    'translation' => [
        'python' => env('DOCUMENT_TRANSLATOR_PYTHON', PHP_OS_FAMILY === 'Windows' ? 'py' : 'python3'),
        'timeout' => (int) env('DOCUMENT_TRANSLATOR_TIMEOUT', 90),
        'appdata' => env('DOCUMENT_TRANSLATOR_APPDATA'),
        'userprofile' => env('DOCUMENT_TRANSLATOR_USERPROFILE'),
        'systemroot' => env('DOCUMENT_TRANSLATOR_SYSTEMROOT'),
    ],
    'ocr' => [
        'pdftoppm' => env('PDFTOPPM_BINARY', 'pdftoppm'),
        'tesseract' => env('TESSERACT_BINARY', 'tesseract'),
        'languages' => env('TESSERACT_LANGUAGES', 'eng+sqi'),
        'tessdata_dir' => env('TESSERACT_DATA_DIR'),
        'dpi' => (int) env('DOCUMENT_OCR_DPI', 150),
        'timeout' => (int) env('DOCUMENT_OCR_TIMEOUT', 20),
        'max_pages' => (int) env('DOCUMENT_OCR_MAX_PAGES', 20),
    ],
];
