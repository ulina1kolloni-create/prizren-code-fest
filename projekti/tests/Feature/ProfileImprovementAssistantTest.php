<?php

namespace Tests\Feature;

use App\Models\Lawyer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileImprovementAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.provider' => 'openai']);
    }

    public function test_profile_review_requires_consent_and_does_not_save_ai_suggestions(): void
    {
        config(['chatbot.openai_key' => 'profile-test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode([
                        'missing_information' => ['A description of services offered.'],
                        'suggestions' => [
                            ['field' => 'biography', 'text' => 'A clearer, factual biography.', 'reason' => 'More direct wording.'],
                            ['field' => 'name', 'text' => 'Unsupported change.', 'reason' => 'Invalid field.'],
                        ],
                    ])],
                ]],
            ]),
        ]);
        [$user, $profile] = $this->createLawyer();

        $this->actingAs($user)
            ->get(route('lawyer.dashboard'))
            ->assertOk()
            ->assertSee(__('app.profile_assistant.title'))
            ->assertSee(__('app.profile_assistant.writing_heading'))
            ->assertSee('data-profile-assistant-panel="review"', false)
            ->assertSee('data-profile-assistant-panel="writing"', false)
            ->assertSee('profile-score-ring', false)
            ->assertSee('profile-assistant-consent', false);
        $dashboardHtml = $this->get(route('lawyer.dashboard'))->getContent();
        $reviewPosition = strpos($dashboardHtml, 'data-profile-assistant-panel="review"');
        $requestsPosition = strpos($dashboardHtml, 'id="consultation-requests"');
        $savedClientsPosition = strpos($dashboardHtml, 'id="saved-clients"');
        $writingPosition = strpos($dashboardHtml, 'data-profile-assistant-panel="writing"');
        $this->assertLessThan($requestsPosition, $reviewPosition);
        $this->assertLessThan($writingPosition, $savedClientsPosition);
        $this->assertSame(2, substr_count($dashboardHtml, 'data-profile-save'));

        $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.analyze'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('consent');
        Http::assertNothingSent();

        $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.analyze'), ['consent' => '1'])
            ->assertOk()
            ->assertJsonPath('suggestions.0.field', 'biography')
            ->assertJsonCount(1, 'suggestions')
            ->assertJsonPath('missing_information.0', 'A description of services offered.');

        $this->assertSame('A short original biography about the lawyer.', $profile->fresh()->biography);
        $this->assertNull($profile->fresh()->services);
        $this->assertDatabaseCount('lawyers', 1);
        Http::assertSent(fn (ClientRequest $request) => str_contains($request['messages'][1]['content'], $profile->name));
    }

    public function test_lawyer_can_generate_text_and_save_only_approved_existing_profile_fields(): void
    {
        config(['chatbot.openai_key' => 'profile-test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [['message' => ['content' => 'A concise client-facing introduction based on the provided profile.']]],
            ]),
        ]);
        [$user, $profile] = $this->createLawyer([
            'verified_at' => now(),
            'verification_status' => 'approved',
        ]);

        $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.write'), [
                'consent' => '1',
                'field' => 'summary',
                'style' => 'modern',
            ])
            ->assertOk()
            ->assertJsonPath('field', 'summary')
            ->assertJsonPath('text', 'A concise client-facing introduction based on the provided profile.');

        $this->patchJson(route('lawyer.profile-assistant.save'), [
            'changes' => [
                'summary' => 'A concise client-facing introduction based on the provided profile.',
            ],
        ])
            ->assertOk()
            ->assertSessionHas('status')
            ->assertJsonPath('profile.summary', 'A concise client-facing introduction based on the provided profile.');

        $profile->refresh();
        $this->assertSame('A short original biography about the lawyer.', $profile->biography);
        $this->assertSame('A concise client-facing introduction based on the provided profile.', $profile->summary);
        $this->assertNull($profile->services);
        $this->assertNull($profile->verified_at);
        $this->assertSame('pending', $profile->verification_status);
        $this->assertDatabaseCount('lawyers', 1);
    }

    public function test_profile_review_suggestion_can_be_saved_after_review(): void
    {
        config(['chatbot.openai_key' => 'profile-test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'missing_information' => [],
                    'suggestions' => [[
                        'field' => 'biography',
                        'text' => 'A revised biography that uses only the lawyer profile facts provided.',
                        'reason' => 'The wording is clearer.',
                    ]],
                ])]]],
            ]),
        ]);
        [$user, $profile] = $this->createLawyer([
            'verified_at' => now(),
            'verification_status' => 'approved',
        ]);

        $review = $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.analyze'), ['consent' => '1'])
            ->assertOk()
            ->assertJsonPath('suggestions.0.field', 'biography');

        $suggestion = $review->json('suggestions.0.text');
        $this->patchJson(route('lawyer.profile-assistant.save'), [
            'changes' => ['biography' => $suggestion],
        ])
            ->assertOk()
            ->assertJsonPath('profile.biography', $suggestion);

        $this->assertSame($suggestion, $profile->fresh()->biography);
        $this->assertNull($profile->fresh()->verified_at);
        $this->assertSame('pending', $profile->fresh()->verification_status);
    }

    public function test_profile_writing_can_use_local_ollama_without_an_openai_key(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
            'chatbot.openai_key' => '',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => ['content' => 'A concise client-facing introduction based on the profile.'],
            ]),
        ]);
        [$user] = $this->createLawyer();

        $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.write'), [
                'consent' => '1',
                'field' => 'summary',
                'style' => 'modern',
            ])
            ->assertOk()
            ->assertJsonPath('text', 'A concise client-facing introduction based on the profile.');

        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'http://ollama.test/api/chat'
            && $request['model'] === 'qwen3:1.7b'
            && $request['think'] === false
            && $request['stream'] === false
            && $request['options']['num_predict'] === 512);
    }

    public function test_profile_writing_bounds_context_sent_to_local_ai(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
            'chatbot.profile_assistant_ollama_timeout' => 120,
            'chatbot.openai_key' => '',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => ['content' => 'A concise profile introduction.'],
            ]),
        ]);
        [$user] = $this->createLawyer([
            'biography' => str_repeat('Profile biography fact. ', 400),
            'specialization_description' => str_repeat('Specialization fact. ', 100),
            'education' => str_repeat('Education fact. ', 100),
            'qualifications' => str_repeat('Qualification fact. ', 100),
            'services' => str_repeat('Service fact. ', 300),
            'summary' => str_repeat('Summary fact. ', 20),
            'email' => 'public-lawyer@example.test',
            'phone' => '+383000000',
        ]);

        $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.write'), [
                'consent' => '1',
                'field' => 'biography',
                'style' => 'modern',
                'draft' => str_repeat('Draft fact. ', 800),
            ])
            ->assertOk();

        Http::assertSent(function (ClientRequest $request) {
            $input = json_decode($request['messages'][1]['content'], true);

            return is_array($input)
                && mb_strlen($input['current_draft_to_improve']) === 4000
                && ! array_key_exists('biography', $input['existing_profile_facts'])
                && ! array_key_exists('public_email', $input['existing_profile_facts'])
                && ! array_key_exists('public_phone', $input['existing_profile_facts'])
                && strlen($request['messages'][1]['content']) < 9000;
        });
    }

    public function test_profile_review_extends_execution_time_and_uses_a_bounded_local_ai_response(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
            'chatbot.profile_assistant_ollama_timeout' => 120,
            'chatbot.openai_key' => '',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'missing_information' => [],
                        'suggestions' => [],
                    ]),
                ],
            ]),
        ]);
        [$user] = $this->createLawyer();

        $this->actingAs($user)
            ->postJson(route('lawyer.profile-assistant.analyze'), ['consent' => '1'])
            ->assertOk();

        $this->assertGreaterThanOrEqual(135, (int) ini_get('max_execution_time'));
        Http::assertSent(fn (ClientRequest $request) => $request['options']['num_predict'] === 2048);
    }

    public function test_profile_assistant_cannot_change_another_lawyers_profile_or_unapproved_fields(): void
    {
        [$user] = $this->createLawyer();
        $this->actingAs($user)
            ->patchJson(route('lawyer.profile-assistant.save'), [
                'changes' => ['name' => 'Changed name'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('changes');

        $otherUser = User::factory()->create(['role' => 'lawyer']);
        $otherProfile = $this->createProfile($otherUser);

        $this->actingAs($user)
            ->patchJson(route('lawyer.profile-assistant.save'), [
                'changes' => ['summary' => 'A changed short summary.'],
            ])
            ->assertOk();
        $this->assertNotSame('A changed short summary.', $otherProfile->fresh()->summary);
    }

    private function createLawyer(array $overrides = []): array
    {
        $user = User::factory()->create([
            'name' => 'Counsel Profile Lawyer',
            'email' => 'profile-lawyer-'.Str::lower(Str::random(8)).'@example.test',
            'role' => 'lawyer',
        ]);

        return [$user, $this->createProfile($user, $overrides)];
    }

    private function createProfile(User $user, array $overrides = []): Lawyer
    {
        return Lawyer::create(array_merge([
            'user_id' => $user->id,
            'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(6)),
            'name' => $user->name,
            'title' => 'Attorney at Law',
            'specialization' => 'Contract Law',
            'city' => 'Pristina',
            'years_experience' => 8,
            'languages' => ['Albanian', 'English'],
            'summary' => 'Legal support for contract matters.',
            'biography' => 'A short original biography about the lawyer.',
        ], $overrides));
    }
}
