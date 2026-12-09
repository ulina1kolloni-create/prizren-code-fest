<?php

namespace Tests\Feature;

use App\Models\ConsultationRequest;
use App\Models\Lawyer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformInsightsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.provider' => 'openai']);
    }

    public function test_dashboard_uses_real_scoped_counts_and_date_filtered_analytics(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        [$lawyerUser, $lawyer] = $this->createLawyer('Contract Law', ['verification_status' => 'approved', 'verified_at' => now()]);
        $this->createLawyer('Family and Divorce Law', ['verification_status' => 'pending']);
        $this->createLawyer('Contract Law', ['is_demo' => true]);
        User::factory()->create(['role' => 'lawyer', 'is_active' => false]);
        $client = User::factory()->create(['role' => 'client']);
        $oldClient = User::factory()->create(['role' => 'client']);
        User::factory()->create(['role' => 'client', 'is_active' => false]);

        ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'Please arrange a consultation about a contract.',
            'status' => 'completed',
        ]);
        $olderBooking = ConsultationRequest::create([
            'user_id' => $oldClient->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'A prior booking outside the selected period.',
            'status' => 'pending',
        ]);
        $olderBooking->forceFill(['created_at' => now()->subDays(3)])->save();

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.dashboard', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertViewHas('analytics', function (array $analytics): bool {
                return $analytics['metrics']['lawyers']['accounts'] === 4
                    && $analytics['metrics']['lawyers']['profiles'] === 2
                    && $analytics['metrics']['lawyers']['active_accounts'] === 3
                    && $analytics['metrics']['lawyers']['inactive_accounts'] === 1
                    && $analytics['metrics']['lawyers']['pending_applications'] === 1
                    && $analytics['metrics']['clients']['total'] === 3
                    && $analytics['metrics']['clients']['active'] === 2
                    && $analytics['metrics']['clients']['inactive'] === 1
                    && $analytics['metrics']['bookings']['total'] === 1
                    && $analytics['metrics']['bookings']['completed'] === 1
                    && $analytics['metrics']['clients']['active_in_period'] === 1
                    && $analytics['monthly'][0]['clients'] === 3
                    && $analytics['monthly'][0]['active_clients'] === 1
                    && $analytics['top_requested'][0]['name'] === 'Contract Law'
                    && $analytics['top_requested'][0]['requests'] === 1;
            })
            ->assertSee('AI platform insights')
            ->assertSee('Lawyer supply and demand');
    }

    public function test_monthly_activity_respects_partial_month_date_boundaries(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(12, 0));
        $admin = User::factory()->create(['role' => 'super_admin']);
        [, $lawyer] = $this->createLawyer('Contract Law');

        foreach (['2026-02-19 23:59:59', '2026-02-20 00:00:00', '2026-03-10 23:59:59', '2026-03-11 00:00:00'] as $date) {
            $client = User::factory()->create(['role' => 'client']);
            $booking = ConsultationRequest::create([
                'user_id' => $client->id,
                'lawyer_id' => $lawyer->id,
                'message' => 'Please arrange a consultation.',
                'status' => 'pending',
            ]);
            $booking->forceFill(['created_at' => $date])->save();
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['from' => '2026-02-20', 'to' => '2026-03-10']))
            ->assertOk()
            ->assertViewHas('analytics', fn (array $analytics): bool => $analytics['metrics']['bookings']['total'] === 2
                && array_column($analytics['monthly'], 'appointments') === [1, 1]
                && array_column($analytics['monthly'], 'active_clients') === [1, 1]);
    }

    public function test_ai_insights_only_select_server_computed_fact_ids(): void
    {
        config(['chatbot.openai_key' => 'platform-test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode([
                        'insight_ids' => ['top_requested', 'invented_fact'],
                        'recommendation_ids' => ['review_applications', 'made_up_recommendation'],
                    ])],
                ]],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'super_admin']);
        [$lawyerUser, $lawyer] = $this->createLawyer('Contract Law', ['verification_status' => 'approved', 'verified_at' => now()]);
        $client = User::factory()->create(['role' => 'client']);
        ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'Please arrange a contract consultation.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->getJson(route('admin.insights', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertJsonCount(1, 'insights')
            ->assertJsonPath('insights.0.id', 'top_requested');

        Http::assertSent(function (ClientRequest $request) use ($client, $lawyerUser): bool {
            $payload = json_decode($request['messages'][1]['content'], true);

            return isset($payload['computed_metrics'])
                && ! str_contains($request['messages'][1]['content'], $client->email)
                && ! str_contains($request['messages'][1]['content'], $lawyerUser->email);
        });
    }

    public function test_platform_insights_can_use_local_ollama_without_an_openai_key(): void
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
                    'intent' => 'pending_applications',
                    'period' => 'all_time',
                    'specialization' => null,
                ])],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->createLawyer('Family and Divorce Law', ['verification_status' => 'pending']);
        $from = now()->subDays(7)->toDateString();
        $to = now()->toDateString();

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.insights.chat'), [
                'question' => 'How many applications are waiting?',
                'from' => $from,
                'to' => $to,
            ])
            ->assertOk()
            ->assertJsonPath('answer', '1 lawyer applications are pending review or awaiting documents.');

        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'http://ollama.test/api/chat'
            && $request['format'] === 'json'
            && $request['model'] === 'qwen3:1.7b');
    }

    public function test_chat_classifier_selects_a_fixed_read_only_query_and_untrusted_sql_is_rejected(): void
    {
        config(['chatbot.openai_key' => 'platform-test-key']);
        $classificationResponse = fn (string $intent, string $period): array => [
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'intent' => $intent,
                        'period' => $period,
                        'specialization' => null,
                    ]),
                ],
            ]],
        ];
        Http::fakeSequence()
            ->push($classificationResponse('pending_applications', 'all_time'))
            ->push($classificationResponse('DROP TABLE users', 'all_time'))
            ->push($classificationResponse('registration_comparison', 'this_month'));
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->createLawyer('Family and Divorce Law', ['verification_status' => 'pending']);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->postJson(route('admin.insights.chat'), [
                'question' => 'How many applications are waiting?',
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('answer', '1 lawyer applications are pending review or awaiting documents.');

        $this->postJson(route('admin.insights.chat'), [
            'question' => 'Run this SQL statement.',
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'I could not map that question to a supported analytics query. Try asking about registrations, bookings, lawyers, clients, locations, or specializations.');
        $this->postJson(route('admin.insights.chat'), [
            'question' => 'Compare this month with last month.',
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('answer', 'There were 1 registrations in this month to date, compared with 0 in the immediately preceding period of equal length.');

        $this->assertDatabaseHas('lawyers', ['specialization' => 'Family and Divorce Law']);
        Http::assertSent(fn (ClientRequest $request) => ! str_contains($request['messages'][0]['content'], 'SELECT *'));
    }

    public function test_analytics_and_export_obey_admin_permissions_and_bound_date_ranges(): void
    {
        $dashboardAdmin = User::factory()->create(['role' => 'admin', 'admin_permissions' => ['dashboard']]);
        $this->actingAs($dashboardAdmin)
            ->get(route('admin.dashboard', ['from' => now()->subYears(2)->toDateString(), 'to' => now()->toDateString()]))
            ->assertSessionHasErrors('from');
        $this->get(route('admin.reports.insights'))
            ->assertForbidden();

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)
            ->get(route('admin.insights'))
            ->assertForbidden();
    }

    public function test_aggregated_csv_export_is_available_to_report_admins_and_escapes_formula_cells(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->createLawyer('Contract Law', ['city' => '=HYPERLINK("https://example.test")']);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.insights', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString("'=HYPERLINK", $response->streamedContent());
    }

    private function createLawyer(string $specialization, array $overrides = []): array
    {
        $user = User::factory()->create([
            'role' => 'lawyer',
            'is_active' => true,
        ]);
        $profile = Lawyer::create(array_merge([
            'user_id' => $user->id,
            'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(8)),
            'name' => $user->name,
            'title' => 'Attorney at Law',
            'specialization' => $specialization,
            'city' => 'Pristina',
            'years_experience' => 5,
            'languages' => ['English'],
            'summary' => 'Legal help for local clients.',
            'biography' => 'A lawyer profile used to validate administrative analytics.',
            'account_status' => 'active',
            'verification_status' => 'pending',
        ], $overrides));

        return [$user, $profile];
    }
}
