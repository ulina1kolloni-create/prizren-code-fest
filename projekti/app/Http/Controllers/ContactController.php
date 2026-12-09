<?php

namespace App\Http\Controllers;

use App\Mail\ContactFormSubmission;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $contactMessage = ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'new',
        ]);

        $recipient = config('mail.to_address');
        $username = config('mail.mailers.smtp.username');
        $password = config('mail.mailers.smtp.password');
        $configured = config('mail.default') === 'smtp'
            && config('mail.mailers.smtp.host') === 'smtp.gmail.com'
            && is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)
            && is_string($username) && filter_var($username, FILTER_VALIDATE_EMAIL)
            && is_string($password) && $password !== ''
            && config('mail.from.address') === $username;

        if (! $configured) {
            Log::warning('Contact message saved, but Gmail SMTP is not configured.', [
                'contact_message_id' => $contactMessage->id,
            ]);

            return back()->withErrors(['email' => __('app.contact.email_not_configured')])->withInput();
        }

        try {
            Mail::to($recipient)->send((new ContactFormSubmission($contactMessage))->locale(app()->getLocale()));
        } catch (TransportExceptionInterface) {
            Log::error('Contact message saved, but email delivery failed.', [
                'contact_message_id' => $contactMessage->id,
            ]);

            return back()->withErrors(['email' => __('app.contact.email_delivery_failed')])->withInput();
        }

        return redirect()->route('contact')->with('status', __('app.contact.success_message'));
    }
}
