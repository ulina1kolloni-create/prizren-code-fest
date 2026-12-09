<!doctype html>
<html lang="{{ app()->getLocale() }}">
<body>
    <h1>{{ __('app.contact.email_heading') }}</h1>
    <p><strong>{{ __('app.contact.your_name') }}:</strong> {{ $contactMessage->name }}</p>
    <p><strong>{{ __('app.contact.email_address') }}:</strong> {{ $contactMessage->email }}</p>
    <p><strong>{{ __('app.contact.subject') }}:</strong> {{ $contactMessage->subject }}</p>
    <p><strong>{{ __('app.contact.message') }}:</strong></p>
    <div style="white-space: pre-wrap">{{ $contactMessage->message }}</div>
</body>
</html>
