<?php

namespace Tests\Feature;

use App\Mail\ContactFormSubmission;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_saves_message_to_database(): void
    {
        Mail::fake();
        $this->configureGmailMailer();

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'subject' => 'Question about legal directory',
                'message' => 'I would like to learn more about your legal directory and available lawyers.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'subject' => 'Question about legal directory',
            'status' => 'new',
        ]);

        $this->assertSame(1, ContactMessage::count());
        Mail::assertSent(ContactFormSubmission::class, fn (ContactFormSubmission $mail) => $mail->hasTo('ulinakolloni0@gmail.com')
            && $mail->contactMessage->email === 'jane@example.com'
            && $mail->envelope()->hasReplyTo('jane@example.com')
            && str_contains($mail->render(), 'I would like to learn more about your legal directory and available lawyers.'));
    }

    public function test_contact_form_reports_missing_gmail_configuration_without_losing_message(): void
    {
        Mail::fake();
        config(['mail.default' => 'log', 'mail.to_address' => null]);

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'subject' => 'Question about legal directory',
                'message' => 'I would like to learn more about your legal directory and available lawyers.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'jane@example.com',
            'status' => 'new',
        ]);
        Mail::assertNothingSent();
    }

    public function test_contact_validation_errors_are_translated_in_albanian(): void
    {
        $this->withSession(['locale' => 'sq'])
            ->from(route('contact'))
            ->post(route('contact.store'), [])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Fusha emri është e detyrueshme.');
    }

    private function configureGmailMailer(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => 'ulinakolloni0@gmail.com',
            'mail.mailers.smtp.password' => 'test-google-app-password',
            'mail.from.address' => 'ulinakolloni0@gmail.com',
            'mail.to_address' => 'ulinakolloni0@gmail.com',
        ]);
    }
}
