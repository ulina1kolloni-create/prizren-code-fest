<?php

namespace Tests\Feature;

use App\Models\LegalDocumentAnalysis;
use App\Models\Specialization;
use App\Models\User;
use App\Services\LocalPdfOcr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;
use ZipArchive;

class LegalDocumentAnalyzerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['document-analysis.provider' => 'openai']);
    }

    public function test_clients_can_analyze_docx_with_consent_and_save_only_the_report(): void
    {
        config(['chatbot.openai_key' => 'test-key']);
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'document_type' => 'Employment agreement',
                            'description' => 'An agreement between an employer and an employee.',
                            'main_purpose' => 'Sets out the employment terms.',
                            'summary' => 'The employee must work the stated hours.',
                            'obligations' => [['text' => 'Work 40 hours each week.', 'reference' => 'Paragraph 1']],
                            'important_dates' => [],
                            'financial_conditions' => [],
                            'rights_and_responsibilities' => [],
                            'potential_concerns' => [],
                            'terminology' => [],
                            'lawyer_questions' => ['Can the working hours change?'],
                            'primary_specialization' => 'Employment and Labor Law',
                            'other_specializations' => [],
                            'confidence' => 'high',
                            'jurisdiction' => 'Not specified',
                        ]),
                    ],
                ]],
            ]),
        ]);

        $client = User::factory()->create(['role' => 'client']);
        $response = $this->actingAs($client)->withSession(['locale' => 'en'])->post(route('document-analyzer.analyze'), [
            'document' => $this->docxUpload('employment-agreement.docx'),
            'consent' => '1',
        ]);

        $response->assertRedirect();
        $analysis = LegalDocumentAnalysis::query()->sole();
        $this->assertSame($client->id, $analysis->user_id);
        $this->assertSame('employment-agreement.docx', $analysis->source_filename);
        $this->assertSame('Employment and Labor Law', $analysis->specialization->name);
        $this->assertSame('Employment agreement', $analysis->analysis['document_type']);
        $this->get(route('document-analyzer', ['analysis' => $analysis->id]))
            ->assertOk()
            ->assertSee('Employment agreement')
            ->assertSee('Paragraph 1')
            ->assertSee('Employment and Labor Law')
            ->assertSee(__('app.document_analyzer.download'))
            ->assertSee(__('app.document_analyzer.print'));

        Http::assertSent(fn (ClientRequest $request) => str_contains($request['messages'][1]['content'], '[Paragraph 1] The employee must work 40 hours each week.')
        );
    }

    public function test_document_analysis_requires_a_client_account_and_explicit_consent(): void
    {
        $file = $this->docxUpload('contract.docx');
        $client = User::factory()->create(['role' => 'client']);

        $this->postJson(route('document-analyzer.analyze'), [
            'document' => $file,
        ])->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'lawyer']))
            ->postJson(route('document-analyzer.analyze'), [
                'document' => $this->docxUpload('contract.docx'),
                'consent' => '1',
            ])->assertForbidden();

        $this->actingAs($client)
            ->postJson(route('document-analyzer.analyze'), [
                'document' => $this->docxUpload('contract.docx'),
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('consent');
    }

    public function test_ai_provider_failure_does_not_save_a_partial_analysis(): void
    {
        config(['chatbot.openai_key' => 'test-key']);
        Http::fake(['*' => Http::response(['error' => 'unavailable'], 503)]);

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)
            ->from(route('document-analyzer'))
            ->post(route('document-analyzer.analyze'), [
                'document' => $this->docxUpload('agreement.docx'),
                'consent' => '1',
            ])
            ->assertRedirect(route('document-analyzer'))
            ->assertSessionHasErrors('document');

        $this->assertDatabaseCount('legal_document_analyses', 0);
    }

    public function test_invalid_ai_credentials_show_a_specific_error_without_saving_a_report(): void
    {
        config(['chatbot.openai_key' => 'test-key']);
        Http::fake([
            '*' => Http::response(['error' => ['code' => 'invalid_api_key']], 401),
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->from(route('document-analyzer'))
            ->post(route('document-analyzer.analyze'), [
                'document' => $this->docxUpload('agreement.docx'),
                'consent' => '1',
            ])
            ->assertRedirect(route('document-analyzer'))
            ->assertSessionHasErrors([
                'document' => __('app.document_analyzer.ai_auth_error'),
            ]);

        $this->assertDatabaseCount('legal_document_analyses', 0);
    }

    public function test_document_analysis_can_use_local_ollama_without_an_openai_key(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'http://127.0.0.1:11434/api/chat',
            'document-analysis.ollama.model' => 'qwen3:1.7b',
            'chatbot.openai_key' => null,
        ]);
        Http::fake([
            '*' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'document_type' => 'Employment agreement',
                        'primary_specialization' => 'Employment and Labor Law',
                    ]),
                ],
            ]),
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->withSession(['locale' => 'en'])->post(route('document-analyzer.analyze'), [
            'document' => $this->docxUpload('agreement.docx'),
            'consent' => '1',
        ])->assertRedirect();

        $this->assertDatabaseCount('legal_document_analyses', 1);
        $this->assertGreaterThanOrEqual(300, (int) ini_get('max_execution_time'));
        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'http://127.0.0.1:11434/api/chat'
            && $request['model'] === 'qwen3:1.7b'
            && $request['think'] === false
            && $request['stream'] === false
            && $request['format'] === 'json'
            && $request['options']['num_ctx'] === 8192
            && $request['options']['num_predict'] === 2048
            && str_ends_with($request['messages'][0]['content'], '/no_think')
            && ! $request->hasHeader('Authorization'));
    }

    public function test_local_ollama_rejects_non_loopback_endpoints(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'https://remote.example.test/api/chat',
        ]);
        Http::fake();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->from(route('document-analyzer'))
            ->post(route('document-analyzer.analyze'), [
                'document' => $this->docxUpload('agreement.docx'),
                'consent' => '1',
            ])
            ->assertRedirect(route('document-analyzer'))
            ->assertSessionHasErrors([
                'document' => __('app.document_analyzer.ollama_configuration_error'),
            ]);

        Http::assertNothingSent();
        $this->assertDatabaseCount('legal_document_analyses', 0);
    }

    public function test_albanian_analysis_translates_report_text_and_preserves_the_english_source(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'http://127.0.0.1:11434/api/chat',
            'document-analysis.ollama.model' => 'qwen3:1.7b',
            'document-analysis.translation.appdata' => 'C:\\Users\\Test\\AppData\\Roaming',
            'document-analysis.translation.userprofile' => 'C:\\Users\\Test',
            'document-analysis.translation.systemroot' => 'C:\\Windows',
            'chatbot.openai_key' => null,
        ]);
        $specialization = Specialization::query()->where('name', 'Employment and Labor Law')->firstOrFail();
        $client = User::factory()->create(['role' => 'client']);
        Http::fake([
            '*' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'document_type' => 'Employment agreement',
                        'description' => 'An agreement between an employer and an employee.',
                        'main_purpose' => 'Sets out the employment terms.',
                        'summary' => 'The employee must work the stated hours.',
                        'obligations' => [['text' => 'Work 40 hours each week.', 'reference' => 'Page 1, Paragraph 1']],
                        'primary_specialization' => $specialization->name,
                        'jurisdiction' => 'Not specified',
                    ]),
                ],
            ]),
        ]);
        $this->fakeLocalTranslator([
            ['id' => 'document_type', 'text' => 'Marrëveshje pune'],
            ['id' => 'description', 'text' => 'Marrëveshje ndërmjet punëdhënësit dhe punonjësit.'],
            ['id' => 'main_purpose', 'text' => 'Përcakton kushtet e punësimit.'],
            ['id' => 'summary', 'text' => 'Punonjësi duhet të punojë orarin e përcaktuar.'],
            ['id' => 'obligations.0.text', 'text' => 'Punoni 40 orë çdo javë.'],
            ['id' => 'obligations.0.reference', 'text' => 'Faqe 1, Paragraf 1'],
            ['id' => 'jurisdiction', 'text' => 'Nuk përcaktohet qartë në dokument'],
        ]);

        $this->actingAs($client)->withSession(['locale' => 'sq'])->post(route('document-analyzer.analyze'), [
            'document' => $this->docxUpload('employment-agreement.docx'),
            'consent' => '1',
        ])->assertRedirect();

        $report = LegalDocumentAnalysis::query()->sole()->analysis;
        $this->assertSame('sq', $report['locale']);
        $this->assertSame('Marrëveshje pune', $report['document_type']);
        $this->assertSame('Marrëveshje ndërmjet punëdhënësit dhe punonjësit.', $report['description']);
        $this->assertSame('Faqe 1, Paragraf 1', $report['obligations'][0]['reference']);
        $this->assertSame('Employment agreement', $report['translations']['en']['document_type']);
        $this->assertSame('en', $report['translations']['en']['locale']);
        $this->assertGreaterThanOrEqual(540, (int) ini_get('max_execution_time'));
        Http::assertSentCount(1);
        Process::assertRan(fn ($process) => str_contains(implode(' ', (array) $process->command), 'translate_report.py')
            && data_get(json_decode((string) $process->input, true), 'target_language') === 'sq'
            && $process->environment['APPDATA'] === 'C:\\Users\\Test\\AppData\\Roaming'
            && $process->environment['USERPROFILE'] === 'C:\\Users\\Test'
            && $process->environment['SYSTEMROOT'] === 'C:\\Windows');
    }

    public function test_saved_report_can_be_translated_and_the_translation_is_cached(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'http://127.0.0.1:11434/api/chat',
            'document-analysis.ollama.model' => 'qwen3:1.7b',
            'chatbot.openai_key' => null,
        ]);
        $client = User::factory()->create(['role' => 'client']);
        $specialization = Specialization::query()->where('name', 'Employment and Labor Law')->firstOrFail();
        $analysis = $client->legalDocumentAnalyses()->create([
            'specialization_id' => $specialization->id,
            'source_filename' => 'agreement.docx',
            'analysis' => [
                'document_type' => 'Employment agreement',
                'summary' => 'The employee works 40 hours each week.',
                'obligations' => [['text' => 'Work 40 hours each week.', 'reference' => 'Paragraph 1']],
                'important_dates' => [['date' => 'Effective Date', 'significance' => 'Agreement starts when signed.', 'reference' => 'Page 2, Paragraph 3']],
                'financial_conditions' => [['condition' => 'The owner pays the service fees.', 'reference' => 'Page 3, Paragraph 2']],
                'rights_and_responsibilities' => [['text' => 'The agent collects rent.', 'reference' => 'Page 4, Paragraph 1']],
                'potential_concerns' => [['issue' => 'Repair limits are unclear.', 'why_review' => 'No spending limit is stated.', 'reference' => 'Page 5, Paragraph 1']],
                'terminology' => [['term' => 'Rent', 'explanation' => 'Money paid by a tenant.', 'reference' => 'Page 6, Paragraph 1']],
                'lawyer_questions' => ['Who pays for repairs?'],
                'jurisdiction' => 'Not specified',
                'primary_specialization' => ['id' => $specialization->id, 'name' => $specialization->name],
                'other_specializations' => [],
                'confidence' => 'medium',
                'locale' => 'en',
            ],
        ]);
        $this->fakeLocalTranslator([
            ['id' => 'document_type', 'text' => 'Marrëveshje pune'],
            ['id' => 'summary', 'text' => 'Punonjësi punon 40 orë në javë.'],
            ['id' => 'obligations.0.text', 'text' => 'Punoni 40 orë në javë.'],
            ['id' => 'obligations.0.reference', 'text' => 'Paragrafi 1'],
            ['id' => 'important_dates.0.date', 'text' => 'Data e hyrjes në fuqi'],
            ['id' => 'important_dates.0.significance', 'text' => 'Marrëveshja hyn në fuqi pas nënshkrimit.'],
            ['id' => 'important_dates.0.reference', 'text' => 'Faqe 2, Paragraf 3'],
            ['id' => 'financial_conditions.0.condition', 'text' => 'Pronari paguan tarifat e shërbimit.'],
            ['id' => 'financial_conditions.0.reference', 'text' => 'Faqe 3, Paragraf 2'],
            ['id' => 'rights_and_responsibilities.0.text', 'text' => 'Agjenti mbledh qiranë.'],
            ['id' => 'rights_and_responsibilities.0.reference', 'text' => 'Faqe 4, Paragraf 1'],
            ['id' => 'potential_concerns.0.issue', 'text' => 'Kufizimet për riparimet janë të paqarta.'],
            ['id' => 'potential_concerns.0.why_review', 'text' => 'Nuk përcaktohet kufi për shpenzimet.'],
            ['id' => 'potential_concerns.0.reference', 'text' => 'Faqe 5, Paragraf 1'],
            ['id' => 'terminology.0.term', 'text' => 'Qiraja'],
            ['id' => 'terminology.0.explanation', 'text' => 'Paratë që paguan qiramarrësi.'],
            ['id' => 'terminology.0.reference', 'text' => 'Faqe 6, Paragraf 1'],
            ['id' => 'lawyer_questions.0', 'text' => 'Kush i paguan riparimet?'],
            ['id' => 'jurisdiction', 'text' => 'Nuk përcaktohet qartë në dokument'],
        ]);

        $this->actingAs($client)
            ->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'sq'])
            ->assertRedirect(route('document-analyzer', [
                'analysis' => $analysis->id,
                'report_locale' => 'sq',
            ]));

        $translatedReport = $analysis->fresh()->analysis;
        $this->assertSame('Employment agreement', $translatedReport['document_type']);
        $this->assertSame('Marrëveshje pune', $translatedReport['translations']['sq']['document_type']);
        $this->assertArrayNotHasKey('translations', $translatedReport['translations']['sq']);
        $this->assertSame('Paragrafi 1', $translatedReport['translations']['sq']['obligations'][0]['reference']);
        $this->assertSame('Marrëveshja hyn në fuqi pas nënshkrimit.', $translatedReport['translations']['sq']['important_dates'][0]['significance']);
        $this->assertSame('Pronari paguan tarifat e shërbimit.', $translatedReport['translations']['sq']['financial_conditions'][0]['condition']);
        $this->assertSame('Agjenti mbledh qiranë.', $translatedReport['translations']['sq']['rights_and_responsibilities'][0]['text']);
        $this->assertSame('Nuk përcaktohet kufi për shpenzimet.', $translatedReport['translations']['sq']['potential_concerns'][0]['why_review']);
        $this->assertSame('Paratë që paguan qiramarrësi.', $translatedReport['translations']['sq']['terminology'][0]['explanation']);
        $this->assertSame('Kush i paguan riparimet?', $translatedReport['translations']['sq']['lawyer_questions'][0]);
        $this->assertSame('Nuk përcaktohet qartë në dokument', $translatedReport['translations']['sq']['jurisdiction']);
        $this->assertSame($specialization->name, $translatedReport['translations']['sq']['primary_specialization']['name']);
        $this->get(route('document-analyzer', ['analysis' => $analysis->id, 'report_locale' => 'sq']))
            ->assertOk()
            ->assertSee('Marrëveshje pune')
            ->assertSee('Punonjësi punon 40 orë në javë.');

        $this->actingAs($client)
            ->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'sq'])
            ->assertRedirect();
        Http::assertNothingSent();
        Process::assertRanTimes(fn ($process) => str_contains(implode(' ', (array) $process->command), 'translate_report.py'), 1);
    }

    public function test_large_local_report_translates_all_fields_before_caching(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'http://127.0.0.1:11434/api/chat',
            'document-analysis.ollama.model' => 'qwen3:1.7b',
            'chatbot.openai_key' => null,
        ]);
        $client = User::factory()->create(['role' => 'client']);
        $specialization = Specialization::query()->where('name', 'Employment and Labor Law')->firstOrFail();
        $obligations = [];
        $firstBatch = [];
        $secondBatch = [];
        for ($index = 0; $index < 11; $index++) {
            $obligations[] = ['text' => "Clause {$index}", 'reference' => 'Page 1'];
            $batch = $index < 10 ? $firstBatch : $secondBatch;
            $batch[] = ['id' => "obligations.{$index}.text", 'text' => "Klauzola {$index}"];
            $batch[] = ['id' => "obligations.{$index}.reference", 'text' => 'Faqe 1'];
            if ($index < 10) {
                $firstBatch = $batch;
            } else {
                $secondBatch = $batch;
            }
        }
        $analysis = $client->legalDocumentAnalyses()->create([
            'specialization_id' => $specialization->id,
            'source_filename' => 'agreement.docx',
            'analysis' => [
                'obligations' => $obligations,
                'locale' => 'en',
            ],
        ]);
        $this->fakeLocalTranslator(array_merge($firstBatch, $secondBatch));

        $this->actingAs($client)
            ->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'sq'])
            ->assertRedirect(route('document-analyzer', [
                'analysis' => $analysis->id,
                'report_locale' => 'sq',
            ]));

        $translatedObligations = $analysis->fresh()->analysis['translations']['sq']['obligations'];
        $this->assertCount(11, $translatedObligations);
        $this->assertSame('Klauzola 0', $translatedObligations[0]['text']);
        $this->assertSame('Klauzola 10', $translatedObligations[10]['text']);
        $this->assertSame('Faqe 1', $translatedObligations[10]['reference']);
        Process::assertRanTimes(fn ($process) => str_contains(implode(' ', (array) $process->command), 'translate_report.py'), 1);
    }

    public function test_legacy_albanian_report_without_translation_can_be_translated_again(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'http://127.0.0.1:11434/api/chat',
            'document-analysis.ollama.model' => 'qwen3:1.7b',
            'chatbot.openai_key' => null,
        ]);
        $client = User::factory()->create(['role' => 'client']);
        $specialization = Specialization::query()->where('name', 'Employment and Labor Law')->firstOrFail();
        $analysis = $client->legalDocumentAnalyses()->create([
            'specialization_id' => $specialization->id,
            'source_filename' => 'agreement.docx',
            'analysis' => [
                'document_type' => 'Employment agreement',
                'summary' => 'The employee works 40 hours each week.',
                'obligations' => [['text' => 'Work 40 hours each week.', 'reference' => 'Page 1, Paragraph 1']],
                'important_dates' => [],
                'financial_conditions' => [],
                'rights_and_responsibilities' => [],
                'potential_concerns' => [],
                'terminology' => [],
                'lawyer_questions' => ['Who pays for repairs?'],
                'primary_specialization' => ['id' => $specialization->id, 'name' => $specialization->name],
                'other_specializations' => [],
                'confidence' => 'medium',
                'locale' => 'sq',
            ],
        ]);
        $this->fakeLocalTranslator([
            ['id' => 'document_type', 'text' => 'Marrëveshje pune'],
            ['id' => 'summary', 'text' => 'Punonjësi punon 40 orë në javë.'],
            ['id' => 'obligations.0.text', 'text' => 'Punoni 40 orë në javë.'],
            ['id' => 'obligations.0.reference', 'text' => 'Faqe 1, Paragraf 1'],
            ['id' => 'lawyer_questions.0', 'text' => 'Kush i paguan riparimet?'],
        ]);

        $this->actingAs($client)
            ->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'sq'])
            ->assertRedirect(route('document-analyzer', [
                'analysis' => $analysis->id,
                'report_locale' => 'sq',
            ]));

        $savedReport = $analysis->fresh()->analysis;
        $this->assertSame('Employment agreement', $savedReport['document_type']);
        $this->assertSame('Marrëveshje pune', $savedReport['translations']['sq']['document_type']);
        $this->assertSame('Kush i paguan riparimet?', $savedReport['translations']['sq']['lawyer_questions'][0]);
        Http::assertNothingSent();
        Process::assertRanTimes(fn ($process) => str_contains(implode(' ', (array) $process->command), 'translate_report.py'), 1);
    }

    public function test_albanian_report_can_be_translated_back_to_english_locally(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'chatbot.openai_key' => null,
        ]);
        $client = User::factory()->create(['role' => 'client']);
        $specialization = Specialization::query()->where('name', 'Employment and Labor Law')->firstOrFail();
        $analysis = $client->legalDocumentAnalyses()->create([
            'specialization_id' => $specialization->id,
            'source_filename' => 'agreement.docx',
            'analysis' => [
                'document_type' => 'Marrëveshje pune',
                'summary' => 'Pronari duhet të paguajë tarifat.',
                'locale' => 'sq',
            ],
        ]);
        $this->fakeLocalTranslator([
            ['id' => 'document_type', 'text' => 'Employment agreement'],
            ['id' => 'summary', 'text' => 'The owner must pay the fees.'],
        ]);

        $this->actingAs($client)
            ->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'en'])
            ->assertRedirect(route('document-analyzer', [
                'analysis' => $analysis->id,
                'report_locale' => 'en',
            ]));

        $this->assertSame(
            'Employment agreement',
            $analysis->fresh()->analysis['translations']['en']['document_type'],
        );
        Process::assertRan(fn ($process) => data_get(
            json_decode((string) $process->input, true),
            'source_language',
        ) === 'sq');
    }

    public function test_missing_local_translation_runtime_shows_an_actionable_message(): void
    {
        config([
            'document-analysis.provider' => 'ollama',
            'document-analysis.ollama.url' => 'http://127.0.0.1:11434/api/chat',
            'document-analysis.ollama.model' => 'qwen3:1.7b',
            'chatbot.openai_key' => null,
        ]);
        $client = User::factory()->create(['role' => 'client']);
        $specialization = Specialization::query()->where('name', 'Employment and Labor Law')->firstOrFail();
        $analysis = $client->legalDocumentAnalyses()->create([
            'specialization_id' => $specialization->id,
            'source_filename' => 'agreement.docx',
            'analysis' => [
                'document_type' => 'Employment agreement',
                'summary' => 'The employee works 40 hours each week.',
                'locale' => 'en',
            ],
        ]);
        Process::fake(fn () => Process::result(errorOutput: 'translation package missing', exitCode: 1));

        $this->actingAs($client)
            ->from(route('document-analyzer', ['analysis' => $analysis->id]))
            ->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'sq'])
            ->assertRedirect(route('document-analyzer', ['analysis' => $analysis->id]))
            ->assertSessionHasErrors([
                'translation' => __('app.document_analyzer.translation_runtime_unavailable'),
            ]);
        $this->assertSame('Employment agreement', $analysis->fresh()->analysis['document_type']);
    }

    public function test_local_ollama_mode_discloses_local_document_processing(): void
    {
        config(['document-analysis.provider' => 'ollama']);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get(route('document-analyzer'))
            ->assertOk()
            ->assertSee(__('app.document_analyzer.consent_local'))
            ->assertSee(__('app.document_analyzer.privacy_copy_local'));
    }

    public function test_scanned_pdf_is_ocr_processed_locally_before_text_is_sent_to_the_ai_provider(): void
    {
        config(['chatbot.openai_key' => 'test-key']);
        $this->mock(LocalPdfOcr::class)
            ->shouldReceive('extract')
            ->once()
            ->andReturn('[Page 1] The employee must work 40 hours each week under this employment agreement.');
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'document_type' => 'Employment agreement',
                            'primary_specialization' => 'Employment and Labor Law',
                        ]),
                    ],
                ]],
            ]),
        ]);

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->withSession(['locale' => 'en'])->post(route('document-analyzer.analyze'), [
            'document' => $this->scannedPdfUpload('scanned-agreement.pdf'),
            'consent' => '1',
        ])->assertRedirect();

        $analysis = LegalDocumentAnalysis::query()->sole();
        $this->assertSame('Employment agreement', $analysis->analysis['document_type']);
        Http::assertSent(fn (ClientRequest $request) => str_contains(
            $request['messages'][1]['content'],
            '[Page 1] The employee must work 40 hours each week',
        ));
    }

    public function test_scanned_pdf_reports_when_local_ocr_tools_are_missing(): void
    {
        config(['document-analysis.ocr.pdftoppm' => '__missing_pdf_renderer_for_test__']);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->from(route('document-analyzer'))
            ->post(route('document-analyzer.analyze'), [
                'document' => $this->scannedPdfUpload('scanned-agreement.pdf'),
                'consent' => '1',
            ])
            ->assertRedirect(route('document-analyzer'))
            ->assertSessionHasErrors([
                'document' => __('app.document_analyzer.ocr_unavailable'),
            ]);

        $this->assertDatabaseCount('legal_document_analyses', 0);
    }

    public function test_document_upload_rejects_files_that_only_claim_to_be_docx(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->from(route('document-analyzer'))
            ->post(route('document-analyzer.analyze'), [
                'document' => UploadedFile::fake()->createWithContent('agreement.docx', 'This is not a Word document.'),
                'consent' => '1',
            ])
            ->assertRedirect(route('document-analyzer'))
            ->assertSessionHasErrors('document');

        $this->assertDatabaseCount('legal_document_analyses', 0);
    }

    public function test_users_cannot_read_or_delete_another_clients_analysis(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $specialization = Specialization::query()->where('name', 'Contract Law')->firstOrFail();
        $analysis = $owner->legalDocumentAnalyses()->create([
            'specialization_id' => $specialization->id,
            'source_filename' => 'agreement.docx',
            'analysis' => ['document_type' => 'Agreement'],
        ]);

        $this->actingAs($otherClient)
            ->get(route('document-analyzer', ['analysis' => $analysis->id]))
            ->assertNotFound();
        $this->post(route('document-analyzer.translate', $analysis->id), ['locale' => 'sq'])
            ->assertNotFound();

        $this->delete(route('document-analyzer.destroy', $analysis->id))
            ->assertNotFound();

        $this->assertDatabaseHas('legal_document_analyses', ['id' => $analysis->id]);

        $this->actingAs($owner)
            ->delete(route('document-analyzer.destroy', $analysis->id))
            ->assertRedirect(route('document-analyzer'));

        $this->assertDatabaseMissing('legal_document_analyses', ['id' => $analysis->id]);
    }

    private function docxUpload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'legal-docx-');
        $archive = new ZipArchive;
        $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $archive->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>The employee must work 40 hours each week.</w:t></w:r></w:p></w:body></w:document>',
        );
        $archive->close();
        $contents = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function fakeLocalTranslator(array $translations): void
    {
        Process::fake(fn () => Process::result(json_encode(
            ['translations' => $translations],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        )));
    }

    private function scannedPdfUpload(string $name): UploadedFile
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << >> /Contents 4 0 R >>',
            "<< /Length 0 >>\nstream\n\nendstream",
        ];
        $contents = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($contents);
            $contents .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xrefOffset = strlen($contents);
        $contents .= "xref\n0 5\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $contents .= sprintf("%010d 00000 n \n", $offset);
        }
        $contents .= "trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $contents);
    }
}
