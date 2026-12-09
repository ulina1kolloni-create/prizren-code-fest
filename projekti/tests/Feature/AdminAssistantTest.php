<?php

namespace Tests\Feature;

use App\Models\ConsultationRequest;
use App\Models\ContactMessage;
use App\Models\Lawyer;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.provider' => 'openai']);
    }

    public function test_assistant_returns_real_lawyer_results_without_sending_profile_data_to_ai(): void
    {
        config(['chatbot.openai_key' => 'assistant-test-key']);
        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => json_encode([
                'intent' => 'search_lawyers',
                'period' => 'all_time',
                'specialization' => 'Criminal Law',
                'query' => null,
            ])]]]]),
        ]);
        Specialization::firstOrCreate(['name' => 'Criminal Law'], ['slug' => 'criminal-law']);
        $lawyer = $this->createLawyer('Jordan Counsel', 'Criminal Law', [
            'email' => 'private.lawyer@example.test',
            'biography' => 'Private profile biography should never be sent to the classifier.',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'Show lawyers specializing in Criminal Law.'])
            ->assertOk()
            ->assertJsonPath('table.total', 1)
            ->assertJsonPath('table.rows.0.cells.0', '#'.$lawyer->id.' · Jordan Counsel')
            ->assertJsonPath('table.rows.0.cells.1', 'Criminal Law')
            ->assertJsonPath('table.rows.0.links.0.label', 'Open in admin');

        Http::assertSent(fn (ClientRequest $request): bool => ! str_contains($request['messages'][1]['content'], 'private.lawyer@example.test')
            && ! str_contains($request['messages'][1]['content'], 'Private profile biography'));
    }

    public function test_assistant_enforces_the_permission_for_each_record_category(): void
    {
        config(['chatbot.openai_key' => 'assistant-test-key']);
        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => json_encode([
                'intent' => 'count_clients',
                'period' => 'all_time',
                'query' => null,
            ])]]]]),
        ]);
        User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'admin', 'admin_permissions' => ['dashboard']]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'How many clients are registered?'])
            ->assertForbidden();
    }

    public function test_assistant_identifies_incomplete_lawyer_profile_fields(): void
    {
        config(['chatbot.openai_key' => 'assistant-test-key']);
        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => json_encode([
                'intent' => 'incomplete_lawyers',
                'period' => 'all_time',
                'specialization' => null,
                'query' => null,
            ])]]]]),
        ]);
        $incomplete = $this->createLawyer('Incomplete Counsel', 'Criminal Law', ['services' => null]);
        $this->createLawyer('Complete Counsel', 'Criminal Law');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'Which lawyer profiles are incomplete?'])
            ->assertOk()
            ->assertJsonPath('table.total', 1)
            ->assertJsonPath('table.rows.0.cells.0', '#'.$incomplete->id.' · Incomplete Counsel')
            ->assertJsonPath('table.rows.0.cells.5', '1 missing fields');
    }

    public function test_admin_assistant_can_use_local_ollama_without_an_openai_key(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
            'chatbot.openai_key' => '',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => ['content' => json_encode([
                    'intent' => 'count_clients',
                    'period' => 'all_time',
                    'query' => null,
                ])],
            ]),
        ]);
        User::factory()->create(['role' => 'client']);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'How many clients are registered?'])
            ->assertOk()
            ->assertJsonPath('answer', __('admin.assistant.answers.client_count', ['count' => 1]));

        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'http://ollama.test/api/chat'
            && $request['format'] === 'json'
            && $request['model'] === 'qwen3:1.7b');
    }

    public function test_contact_message_search_is_permission_gated_and_hides_message_body_and_email(): void
    {
        config(['chatbot.openai_key' => 'assistant-test-key']);
        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => json_encode([
                'intent' => 'contact_messages',
                'period' => 'all_time',
            ])]]]]),
        ]);
        $contact = ContactMessage::create([
            'name' => 'Taylor Client',
            'email' => 'private.sender@example.test',
            'subject' => 'Consultation question',
            'message' => 'Private message body is not needed for this summary.',
            'status' => 'new',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'Show recent contact message summaries.'])
            ->assertOk()
            ->assertJsonPath('table.total', 1)
            ->assertJsonPath('table.rows.0.cells.0', '#'.$contact->id.' · Consultation question')
            ->assertDontSee('private.sender@example.test')
            ->assertDontSee('Private message body');

        Http::assertSent(fn (ClientRequest $request): bool => ! str_contains($request['messages'][1]['content'], 'private.sender@example.test')
            && ! str_contains($request['messages'][1]['content'], 'Private message body'));
    }

    public function test_lawyer_verification_action_is_pending_until_one_time_confirmation_and_is_audited(): void
    {
        config(['chatbot.openai_key' => 'assistant-test-key']);
        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => json_encode([
                'intent' => 'prepare_action',
                'action' => 'approve_lawyer',
                'query' => 'Jordan Counsel',
                'record_id' => null,
            ])]]]]),
        ]);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $lawyer = $this->createLawyer('Jordan Counsel', 'Criminal Law');

        $response = $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'Approve lawyer Jordan Counsel.'])
            ->assertOk()
            ->assertJsonPath('confirmation.summary', 'Approve lawyer application #'.$lawyer->id.' for Jordan Counsel in Criminal Law.');
        $token = $response->json('confirmation.token');

        $this->assertSame(48, strlen($token));
        $this->assertDatabaseHas('lawyers', ['id' => $lawyer->id, 'verification_status' => 'pending']);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'lawyer_verification_approved']);

        $this->postJson(route('admin.assistant.confirm'), ['token' => $token])
            ->assertOk()
            ->assertJsonPath('message', 'Confirmed action completed: Approve lawyer application #'.$lawyer->id.' for Jordan Counsel in Criminal Law.');
        $this->assertDatabaseHas('lawyers', ['id' => $lawyer->id, 'verification_status' => 'approved']);
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $admin->id,
            'action' => 'lawyer_verification_approved',
            'subject_id' => $lawyer->id,
        ]);
        $this->postJson(route('admin.assistant.confirm'), ['token' => $token])->assertStatus(409);
    }

    public function test_booking_status_changes_require_confirmation_and_use_existing_audited_management_action(): void
    {
        config(['chatbot.openai_key' => 'assistant-test-key']);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $lawyer = $this->createLawyer('Jordan Counsel', 'Criminal Law');
        $booking = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'Private request details.',
            'status' => 'pending',
        ]);
        Http::fake([
            '*' => Http::response(['choices' => [['message' => ['content' => json_encode([
                'intent' => 'prepare_action',
                'action' => 'update_booking_status',
                'record_id' => $booking->id,
                'target_status' => 'cancelled',
            ])]]]]),
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.assistant.ask'), ['question' => 'Cancel booking #'.$booking->id.'.'])
            ->assertOk()
            ->assertJsonPath('confirmation.summary', 'Change booking #'.$booking->id.' for client '.$client->name.' with lawyer Jordan Counsel to Cancelled.');
        $token = $response->json('confirmation.token');
        $this->assertDatabaseHas('consultation_requests', ['id' => $booking->id, 'status' => 'pending']);

        $this->postJson(route('admin.assistant.confirm'), ['token' => $token])->assertOk();
        $this->assertDatabaseHas('consultation_requests', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'appointment_updated',
            'subject_id' => $booking->id,
        ]);
    }

    private function createLawyer(string $name, string $specialization, array $overrides = []): Lawyer
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'lawyer',
        ]);
        $attributes = array_merge([
            'user_id' => $user->id,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'name' => $name,
            'title' => 'Attorney at Law',
            'specialization' => $specialization,
            'specialization_description' => 'Experienced in this legal field.',
            'city' => 'Pristina',
            'years_experience' => 5,
            'languages' => ['English'],
            'summary' => 'A concise profile summary.',
            'biography' => 'A professional profile biography.',
            'services' => 'Legal consultation and representation.',
            'qualifications' => 'Bar admission.',
            'education' => 'Law degree.',
            'account_status' => 'active',
            'verification_status' => 'pending',
        ], $overrides);

        return Lawyer::create($attributes);
    }
}
