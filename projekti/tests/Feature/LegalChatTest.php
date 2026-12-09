<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LegalChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'chatbot.provider' => 'openai',
            'chatbot.openai_key' => '',
        ]);
    }

    public function test_homepage_renders_parseable_chatbot_configuration(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('data-ai-chat-launcher', $html);
        $this->assertMatchesRegularExpression(
            '/<script type="application\/json" data-ai-chat-config>(.*?)<\/script>/s',
            $html,
        );
        preg_match('/<script type="application\/json" data-ai-chat-config>(.*?)<\/script>/s', $html, $matches);
        $configuration = json_decode($matches[1] ?? '', true);

        $this->assertIsArray($configuration);
        $this->assertSame(__('app.chat.welcome'), $configuration['text']['welcome'] ?? null);
        $this->assertSame(__('app.specialties.employment-and-labor-law'), $configuration['specialties']['Employment and Labor Law'] ?? null);
    }

    public function test_legal_assistant_is_only_shown_on_guest_homepage_and_to_clients(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertDontSee('data-ai-chat');

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('data-ai-chat');

        $lawyer = User::factory()->create(['role' => 'lawyer']);
        $this->actingAs($lawyer)->get(route('lawyer.dashboard'))
            ->assertOk()
            ->assertDontSee('data-ai-chat');
    }

    public function test_authenticated_non_clients_cannot_use_legal_assistant_endpoints(): void
    {
        $lawyer = User::factory()->create(['role' => 'lawyer']);
        $this->actingAs($lawyer)
            ->postJson(route('ai-assistant.message'), ['message' => 'I need help with a contract.'])
            ->assertForbidden();

        $this->postJson(route('ai-assistant.reset'))->assertForbidden();
    }

    public function test_chatbot_returns_a_database_validated_specialization(): void
    {
        $this->postJson(route('ai-assistant.message'), [
            'message' => 'I am having problems with my landlord and eviction.',
        ])
            ->assertOk()
            ->assertJsonPath('classification.primary_specialization', 'Property and Real Estate Law')
            ->assertJsonStructure([
                'reply',
                'classification' => [
                    'primary_specialization',
                    'secondary_specializations',
                    'confidence',
                    'reason',
                    'summary',
                    'follow_up_needed',
                    'urgent_assistance',
                    'lawyers',
                ],
            ]);
    }

    public function test_chatbot_asks_a_follow_up_for_vague_input(): void
    {
        $this->postJson(route('ai-assistant.message'), [
            'message' => 'I have a legal problem.',
        ])
            ->assertOk()
            ->assertJsonPath('classification.primary_specialization', null)
            ->assertJsonPath('classification.follow_up_needed', true);
    }

    public function test_chatbot_can_classify_using_ollama(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'primary_specialization' => 'Property and Real Estate Law',
                        'secondary_specializations' => [],
                        'confidence' => 'high',
                        'reason' => 'This concerns a landlord and tenant.',
                        'summary' => 'The tenant is facing eviction.',
                        'follow_up_needed' => false,
                        'follow_up_question' => null,
                        'urgent_assistance' => false,
                    ]),
                ],
            ]),
        ]);

        $this->postJson(route('ai-assistant.message'), [
            'message' => 'My landlord is trying to evict me.',
        ])
            ->assertOk()
            ->assertJsonPath('classification.primary_specialization', 'Property and Real Estate Law');

        Http::assertSent(fn (Request $request) => $request->url() === 'http://ollama.test/api/chat'
            && $request['model'] === 'qwen3:1.7b'
            && $request['think'] === false
            && $request['stream'] === false
            && $request['format'] === 'json');
    }

    public function test_chatbot_reports_ollama_failures_instead_of_returning_a_fallback(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response(['error' => 'model not found'], 404),
        ]);

        $this->postJson(route('ai-assistant.message'), [
            'message' => 'My landlord is trying to evict me.',
        ])
            ->assertStatus(503)
            ->assertJsonPath('message', __('app.chat.ollama_unavailable'));
    }

    public function test_chatbot_still_supports_openai(): void
    {
        config([
            'chatbot.provider' => 'openai',
            'chatbot.openai_key' => 'test-key',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'primary_specialization' => 'Property and Real Estate Law',
                            'secondary_specializations' => [],
                            'confidence' => 'high',
                            'reason' => 'This concerns a landlord and tenant.',
                            'summary' => 'The tenant is facing eviction.',
                            'follow_up_needed' => false,
                            'follow_up_question' => null,
                            'urgent_assistance' => false,
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->postJson(route('ai-assistant.message'), [
            'message' => 'My landlord is trying to evict me.',
        ])
            ->assertOk()
            ->assertJsonPath('classification.primary_specialization', 'Property and Real Estate Law');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['response_format']['type'] === 'json_object');
    }

    public function test_chatbot_rejects_empty_input_and_resets_history(): void
    {
        $this->postJson(route('ai-assistant.message'), ['message' => ''])
            ->assertUnprocessable();

        $this->postJson(route('ai-assistant.reset'))
            ->assertOk()
            ->assertJson(['ok' => true]);
    }
}
