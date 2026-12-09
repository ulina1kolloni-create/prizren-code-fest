# Counsel

Counsel is a Laravel directory prototype for discovering legal professionals. Public visitors can search profiles and browse specialties without an account. Clients create an account only to save profiles or send a consultation request; lawyer accounts can create and edit a public profile.

## Run locally

Requirements: PHP 8.2+ with PDO MySQL, Composer, Node.js/npm, and MySQL or MariaDB. phpMyAdmin can be used to manage the database; Laravel continues to provide the backend and frontend.

For a new installation, create an empty database in phpMyAdmin and set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` to match your server. The example configuration uses MySQL. The following commands create tables and sample data; they do not transfer records from an existing database.

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (Select-String -Path .env -Pattern '^APP_KEY=$' -Quiet) { php artisan key:generate }
php artisan migrate --seed
php artisan storage:link
npm.cmd install
npm.cmd run build
php artisan serve
```

Open the local URL printed by `php artisan serve`. Keep an existing `.env` and check that `DB_CONNECTION` and `DB_DATABASE` point at the intended local database before migrating.

This local installation was transferred from SQLite to the `counsel` MySQL database. The original `database/database.sqlite` remains as a backup from the time of transfer; it will not include later changes. Protect it like the live database because it contains application data. Do not run `migrate:fresh` on an existing database: it deletes its tables and data. For production, use a dedicated database account with a strong password instead of the local root account.

`php artisan db:seed` adds six clearly labeled sample lawyer profiles. They are illustrative development data, not real lawyers or verified credentials. Re-run the seeder safely to refresh those profiles. Client and lawyer accounts can be created from the public Sign up flow; each role has its own registration route and the login form checks the selected account type.

## Features

- Public homepage, legal specialty links, searchable directory, public profile pages, and responsive navigation.
- Directory filters for specialization, location, minimum experience, language, and consultation fee, with relevance, experience, and price sorting.
- Separate client and lawyer registration roles, secure password hashing, session regeneration, and role checks for account-only routes.
- Consultation requests are validated and persisted before the site reports that a request was sent. A request is not presented as a confirmed appointment.
- Lawyer profile editing and an account inbox for consultation requests. Lawyer profiles require admin approval and an active account before appearing in the public directory.
- Profile browsing remains public; saving a profile or requesting a consultation requires a client account.
- The client-only legal document analyzer accepts PDF and DOCX files with drag-and-drop, previews files locally, explains their contents with the configured AI provider, and recommends an existing directory specialization. Original files are processed transiently and not stored; only the client-owned analysis report is saved, downloadable/printable, and deletable.

## Administration

The administration dashboard uses the existing `users`, `lawyers`, and `consultation_requests` tables. Its migrations add account and verification states, soft deletes, specialization records, private credential document metadata, audit history, and per-admin notifications.

After migrating, create the initial Super Admin interactively from the project directory:

```powershell
php artisan admin:create-super-admin
```

The command prompts for a name, email, and password of at least 12 characters. It can only create the first Super Admin; it does not install a default account or password. Sign in at `/admin/sign-in`, then use `/admin` for the dashboard. The admin header language selector switches the dashboard between Albanian and English and remembers the selection in the session. Use the Super Admin interface to create admins with explicit permissions or moderators who can review lawyer applications. Only a Super Admin can change administrator roles and permissions.

The dashboard includes user, lawyer, appointment, verification, specialization, notification, audit, and CSV-report views. Account and appointment deletions are soft deletes so linked records remain available. Lawyer credential files are stored on Laravel's private local disk and downloaded only through the authorized admin route. Profile pictures use the public storage disk; `php artisan storage:link` enables their public URLs.

Contact form messages are saved to the database and emailed using Laravel's SMTP mailer (no separate PHPMailer installation is used). For Gmail, set `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME` to the sending Gmail address, `MAIL_PASSWORD` to a Google App Password, `MAIL_FROM_ADDRESS` to that same sending address, and `MAIL_TO_ADDRESS` to the recipient inbox. Generate an App Password in your Google account with 2-Step Verification enabled; do not use your normal Google password. After editing `.env`, run `php artisan config:clear`.

The website's AI assistants use the provider configured by `CHATBOT_PROVIDER`. To run chat, profile writing, case assistance, and admin AI tools locally without API charges, set `CHATBOT_PROVIDER=ollama`, install Ollama, and pull the model selected by `CHATBOT_OLLAMA_MODEL` (default `qwen3:1.7b`). The document analyzer is configured separately with `DOCUMENT_ANALYZER_PROVIDER=ollama` and `DOCUMENT_OLLAMA_MODEL`. Both local Ollama endpoints default to loopback addresses. For offline Albanian report translations, install Python 3.11 or later and run `py -3 -m pip install -r requirements-local-translation.txt` followed by `py -3 scripts\install_albanian_translation.py` on Windows. On macOS/Linux, replace `py -3` with `python3`. Set `DOCUMENT_TRANSLATOR_PYTHON` if the Python launcher is not on `PATH`. On Windows, PHP's built-in development server may remove `APPDATA`, `USERPROFILE`, and `SYSTEMROOT` from child processes; set `DOCUMENT_TRANSLATOR_APPDATA`, `DOCUMENT_TRANSLATOR_USERPROFILE`, and `DOCUMENT_TRANSLATOR_SYSTEMROOT` in `.env` to the corresponding paths for the account running Laravel (commonly `C:\Users\<you>\AppData\Roaming`, `C:\Users\<you>`, and `C:\Windows`). The translation models are downloaded separately from the source code and run locally. Document text is not sent to OpenAI or another remote API when the analyzer is configured for Ollama. Clients must consent before extracted document text is analyzed. The analyzer stores only the generated report, not the source document or full extracted text. Albanian analyses are generated in English and then translated field-by-field with the offline English↔Albanian translator; the English version is retained as a cached alternate. Saved reports can also be translated on demand; translations are cached with the report, and the original analysis remains unchanged. Machine translation may miss legal nuance; users should have important terms reviewed by a qualified lawyer. Scanned PDFs are OCR-processed locally and require Poppler (`pdftoppm`) and Tesseract on the server, with the `eng` and `sqi` Tesseract language data installed. Configure `PDFTOPPM_BINARY`, `TESSERACT_BINARY`, `TESSERACT_LANGUAGES`, or the optional `TESSERACT_DATA_DIR` in `.env` if needed; OCR is limited to 20 pages per scanned PDF by default. The analyzer extends PHP's execution time to accommodate the configured AI request timeout and local translation timeout.

The migration files for the administration features are `database/migrations/2026_11_25_000001_add_administration_support.php` and `database/migrations/2026_11_25_000002_create_admin_notifications_table.php`.

## Checks

```sh
php artisan test
php vendor\bin\pint --test
npm.cmd run build
```

## Notes

Counsel helps users discover legal professionals; it is not a law firm and does not provide legal advice. Demo profile photographs load from Unsplash. The support email shown in the footer is a reserved `.example` placeholder; replace it before launch. Do not put confidential case details into an initial consultation request.
