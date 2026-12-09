<?php

namespace Tests\Feature;

use App\Models\CaseAssistantSummary;
use App\Models\CaseAssistantTask;
use App\Models\ConsultationRequest;
use App\Models\ConversationMessage;
use App\Models\Lawyer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CaseManagementAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.provider' => 'openai']);
    }

    public function test_lawyer_can_generate_and_approve_a_case_summary_and_selected_tasks(): void
    {
        config(['chatbot.openai_key' => 'case-test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'case_summary' => 'The client reports a contract issue.',
                            'main_issue' => 'A contract deadline may apply.',
                            'parties' => [['party' => 'Client', 'role' => 'Requesting party', 'reference' => 'Initial request']],
                            'timeline' => [['date' => '2030-01-02', 'event' => 'Deadline mentioned', 'reference' => 'Initial request']],
                            'important_dates' => [['date' => '2030-01-02', 'significance' => 'Filing deadline stated', 'reference' => 'Initial request']],
                            'potential_issues' => [['issue' => 'Deadline needs verification', 'why_review' => 'Confirm the source document.', 'reference' => 'Initial request']],
                            'missing_information' => [['item' => 'Signed agreement', 'why' => 'No copy is attached.', 'reference' => 'Case records']],
                            'important_documents' => [['document' => 'Signed agreement', 'status' => 'Mentioned, not attached', 'reference' => 'Client message']],
                            'suggested_next_steps' => [['step' => 'Review the agreement', 'reason' => 'Check the reported deadline.', 'reference' => 'Client message']],
                            'suggested_tasks' => [[
                                'title' => 'Review the reported deadline',
                                'reason' => 'Verify it against the source document.',
                                'due_date' => '2030-01-02',
                                'reference' => 'Initial request',
                            ]],
                            'possible_specializations' => ['Contract Law', 'Invented Specialization'],
                            'confidence' => 'high',
                        ]),
                    ],
                ]],
            ]),
        ]);

        [$lawyerUser, $lawyer, $client, $case] = $this->createCase();
        ConversationMessage::create([
            'consultation_request_id' => $case->id,
            'sender_id' => $client->id,
            'body' => 'Private Client private-client@example.test says the deadline is 2030-01-02.',
        ]);

        $this->actingAs($lawyerUser)
            ->withSession(['locale' => 'en'])
            ->postJson(route('lawyer.cases.summary', $case), ['consent' => '1'])
            ->assertOk()
            ->assertJsonPath('summary.main_issue', 'A contract deadline may apply.')
            ->assertJsonPath('summary.important_dates.0.deadline_state', 'upcoming')
            ->assertJsonPath('summary.possible_specializations.0', 'Contract Law')
            ->assertJsonCount(1, 'summary.possible_specializations');

        $this->assertDatabaseCount('case_assistant_summaries', 0);
        $this->assertDatabaseCount('case_assistant_tasks', 0);
        Http::assertSent(function (ClientRequest $request) use ($client, $lawyerUser) {
            $content = $request['messages'][1]['content'];
            $systemPrompt = $request['messages'][0]['content'];

            return str_contains($content, '[REDACTED ACCOUNT IDENTITY]')
                && str_contains($systemPrompt, 'Respond only in Albanian')
                && str_contains($systemPrompt, 'Every human-readable string value in the JSON must be Albanian')
                && str_contains($content, '"client":"Klienti"')
                && str_contains($content, 'Asnjë dokument i çështjes nuk është bashkëngjitur ose ruajtur')
                && ! str_contains($content, $client->name)
                && ! str_contains($content, $client->email)
                && ! str_contains($content, $lawyerUser->email);
        });

        $summary = session('case_assistant.'.$lawyerUser->id.'.'.$case->id.'.summary');
        $this->assertIsArray($summary);
        $taskId = $summary['suggested_tasks'][0]['id'];

        $this->postJson(route('lawyer.cases.summary.save', $case))
            ->assertOk()
            ->assertJsonPath('message', __('app.case_assistant.summary_saved'));

        $savedSummary = CaseAssistantSummary::query()->sole();
        $this->assertSame('The client reports a contract issue.', $savedSummary->summary['case_summary']);
        $this->assertNotNull($savedSummary->approved_at);
        $this->assertDatabaseCount('case_assistant_tasks', 0);

        $this->postJson(route('lawyer.cases.tasks.approve', $case), ['task_ids' => [$taskId]])
            ->assertOk()
            ->assertJsonPath('tasks.0.title', 'Review the reported deadline');

        $task = CaseAssistantTask::query()->sole();
        $this->assertSame($lawyerUser->id, $task->lawyer_id);
        $this->assertSame('2030-01-02', $task->due_date->toDateString());
        $this->assertDatabaseHas('case_assistant_audit_logs', ['action' => 'summary_approved']);
        $this->assertDatabaseHas('case_assistant_audit_logs', ['action' => 'tasks_approved']);

        $this->patch(route('lawyer.cases.tasks.complete', [$case, $task]))
            ->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertDatabaseHas('case_assistant_audit_logs', ['action' => 'task_completed']);
    }

    public function test_case_assistant_requires_consent_and_hides_cases_owned_by_other_lawyers(): void
    {
        config(['chatbot.openai_key' => 'case-test-key']);
        Http::fake();
        [$lawyerUser, , , $case] = $this->createCase();
        [$otherLawyerUser] = $this->createCase();

        $this->actingAs($lawyerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('lawyer.cases.show', $case))
            ->assertOk()
            ->assertSee('Case overview and insights')
            ->assertSee('data-case-assistant', false);

        $this->postJson(route('lawyer.cases.summary', $case), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('consent');

        $this->get(route('lawyer.cases.show', ConsultationRequest::query()->where('lawyer_id', '!=', $case->lawyer_id)->firstOrFail()))
            ->assertNotFound();

        $this->actingAs($otherLawyerUser)
            ->postJson(route('lawyer.cases.chat', $case), [
                'consent' => '1',
                'message' => 'Summarize this case.',
            ])
            ->assertNotFound();

        Http::assertNothingSent();
        $this->assertDatabaseCount('case_assistant_audit_logs', 0);
    }

    public function test_case_chat_uses_redacted_scoped_case_context_and_does_not_save_chat_content(): void
    {
        config(['chatbot.openai_key' => 'case-test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'The client reports a contract concern.'],
                ]],
            ]),
        ]);
        [$lawyerUser, , $client, $case] = $this->createCase();
        ConversationMessage::create([
            'consultation_request_id' => $case->id,
            'sender_id' => $client->id,
            'body' => 'Private Client says the other party missed the agreed date.',
        ]);

        $this->actingAs($lawyerUser)
            ->withSession(['locale' => 'en'])
            ->postJson(route('lawyer.cases.chat', $case), [
                'consent' => '1',
                'message' => 'Summarize the client update.',
                'history' => [['role' => 'user', 'content' => 'Private Client asked me for a summary.']],
            ])
            ->assertOk()
            ->assertJsonPath('reply', 'The client reports a contract concern.');

        Http::assertSent(function (ClientRequest $request) use ($client) {
            $content = collect($request['messages'])
                ->pluck('content')
                ->filter(fn ($content) => is_string($content))
                ->implode("\n");

            return str_contains($content, 'missed the agreed date')
                && str_contains($content, '[REDACTED ACCOUNT IDENTITY]')
                && ! str_contains($content, $client->name)
                && ! str_contains($content, $client->email);
        });

        $this->assertDatabaseHas('case_assistant_audit_logs', [
            'lawyer_id' => $lawyerUser->id,
            'consultation_request_id' => $case->id,
            'action' => 'case_question_asked',
        ]);
        $this->assertDatabaseCount('case_assistant_summaries', 0);
        $this->assertDatabaseCount('case_assistant_tasks', 0);
        $this->assertDatabaseCount('case_assistant_audit_logs', 1);
    }

    public function test_case_chat_can_use_local_ollama_without_an_openai_key(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
            'chatbot.openai_key' => '',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => ['content' => 'The case records describe a contract concern.'],
            ]),
        ]);
        [$lawyerUser, , , $case] = $this->createCase();

        $this->actingAs($lawyerUser)
            ->withSession(['locale' => 'en'])
            ->postJson(route('lawyer.cases.chat', $case), [
                'consent' => '1',
                'message' => 'Summarize this case.',
            ])
            ->assertOk()
            ->assertJsonPath('reply', 'The case records describe a contract concern.');

        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'http://ollama.test/api/chat'
            && $request['model'] === 'qwen3:1.7b'
            && $request['options']['num_predict'] === 1024
            && str_contains($request['messages'][0]['content'], 'Answer only in Albanian')
            && $request['think'] === false);
    }

    public function test_ollama_case_summary_extends_php_execution_limit(): void
    {
        config([
            'chatbot.provider' => 'ollama',
            'chatbot.ollama_url' => 'http://ollama.test/api/chat',
            'chatbot.ollama_model' => 'qwen3:1.7b',
            'chatbot.openai_key' => '',
        ]);
        Http::fake([
            'http://ollama.test/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'case_summary' => 'The client reports a contract issue.',
                        'main_issue' => 'A contract term needs review.',
                    ]),
                ],
            ]),
        ]);
        [$lawyerUser, , , $case] = $this->createCase();

        $this->actingAs($lawyerUser)
            ->withSession(['locale' => 'en'])
            ->postJson(route('lawyer.cases.summary', $case), ['consent' => '1'])
            ->assertOk()
            ->assertJsonPath('summary.case_summary', 'The client reports a contract issue.');

        $this->assertGreaterThanOrEqual(135, (int) ini_get('max_execution_time'));
        Http::assertSent(fn (ClientRequest $request) => $request['options']['num_predict'] === 512
            && is_array($request['format'])
            && $request['format']['properties']['timeline']['maxItems'] === 2
            && in_array('confidence', $request['format']['required'], true)
            && str_contains($request['messages'][0]['content'], 'Keep the JSON compact')
            && str_contains($request['messages'][0]['content'], 'Omit optional list keys'));
    }

    private function createCase(): array
    {
        $suffix = Str::lower(Str::random(8));
        $lawyerUser = User::factory()->create([
            'name' => 'Counsel Lawyer',
            'email' => 'counsel-lawyer-'.$suffix.'@example.test',
            'role' => 'lawyer',
        ]);
        $lawyer = Lawyer::create([
            'user_id' => $lawyerUser->id,
            'slug' => Str::slug(fake()->unique()->name()),
            'name' => 'Counsel Lawyer',
            'title' => 'Attorney at Law',
            'specialization' => 'Contract Law',
            'city' => 'Pristina',
            'years_experience' => 8,
            'languages' => ['Albanian', 'English'],
            'summary' => 'Legal support.',
            'biography' => 'Counsel Lawyer provides legal support to clients.',
        ]);
        $client = User::factory()->create([
            'name' => 'Private Client',
            'email' => 'private-client-'.$suffix.'@example.test',
            'role' => 'client',
        ]);
        $case = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'Private Client '.$client->email.' contacted Counsel Lawyer '.$lawyerUser->email.'. My deadline is 2030-01-02.',
            'status' => 'pending',
        ]);

        return [$lawyerUser, $lawyer, $client, $case];
    }
}
