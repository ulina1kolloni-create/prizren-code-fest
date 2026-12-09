<?php

namespace Tests\Feature;

use App\Models\ConsultationRequest;
use App\Models\Lawyer;
use App\Models\LawyerReview;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LegalDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_navigation_is_limited_and_lawyer_profiles_require_login(): void
    {
        $lawyer = $this->createLawyer();

        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('Find the right lawyer')
            ->assertSee('Create an account')
            ->assertDontSee(route('lawyers.index'), false);

        $this->get(route('lawyers.index'))->assertRedirect(route('login'));
        $this->get(route('lawyers.show', $lawyer))->assertRedirect(route('login'));
        $this->get(route('questionnaire'))->assertRedirect(route('login'));
        $this->get(route('how-it-works'))->assertRedirect(route('about').'#how-it-works');

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->get(route('lawyers.show', $lawyer))
            ->assertOk()
            ->assertSee($lawyer->name)
            ->assertSee('Demo profile')
            ->assertSee('Verified');
    }

    public function test_public_pages_render_in_both_languages_and_language_switch_stays_on_page(): void
    {
        foreach (['sq', 'en'] as $locale) {
            foreach (['/', '/specializations', '/about', '/contact', '/register', '/login'] as $path) {
                $response = $this->withSession(['locale' => $locale])
                    ->get($path)
                    ->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertDontSee('app.ui.')
                    ->assertDontSee('app.specialties.');

                if ($path === '/specializations') {
                    $response->assertSee($locale === 'sq' ? 'E drejta penale' : 'Criminal Law');
                }
            }
        }

        $this->withSession(['locale' => 'sq'])
            ->from(route('about'))
            ->post(route('language.switch'), ['locale' => 'en'])
            ->assertRedirect(route('about'))
            ->assertSessionHas('locale', 'en');

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('lang="en"', false);
    }

    public function test_authenticated_dashboards_and_tools_render_without_untranslated_keys(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $lawyer = $this->createLawyer();
        $this->actingAs($client)->withSession(['locale' => 'sq']);

        foreach (['client.dashboard', 'lawyers.index', 'lawyers.saved', 'lawyers.compare', 'questionnaire'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertDontSee('app.ui.')
                ->assertDontSee('app.specialties.');
        }

        foreach (['lawyers.show', 'consultations.create', 'lawyers.save.confirm'] as $routeName) {
            $this->get(route($routeName, $lawyer))
                ->assertOk()
                ->assertDontSee('app.ui.')
                ->assertDontSee('app.specialties.');
        }

        $lawyerUser = User::factory()->create(['role' => 'lawyer']);
        $this->actingAs($lawyerUser)->withSession(['locale' => 'en']);

        $lawyerNavRoutes = [
            'lawyer.dashboard',
            'lawyer.profile.edit',
            'lawyer.appointments',
            'lawyer.clients',
            'lawyer.messages',
            'lawyer.reviews',
            'lawyer.settings',
        ];

        foreach (['en', 'sq'] as $locale) {
            $this->withSession(['locale' => $locale]);

            foreach ($lawyerNavRoutes as $routeName) {
                $response = $this->get(route($routeName))
                    ->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertDontSee('app.ui.')
                    ->assertDontSee('app.specialties.');

                if ($routeName === 'lawyer.dashboard') {
                    foreach (array_slice($lawyerNavRoutes, 1) as $navRoute) {
                        $response->assertSee('href="'.route($navRoute).'"', false);
                    }
                }
            }
        }
    }

    public function test_lawyers_get_a_distinct_workspace_and_private_saved_client_identity_is_not_exposed(): void
    {
        $lawyerUser = User::factory()->create(['name' => 'Lawyer Workspace', 'role' => 'lawyer']);
        $lawyer = $this->createLawyer(['user_id' => $lawyerUser->id, 'is_demo' => false]);
        $savedByOne = User::factory()->create(['name' => 'Private Client One', 'email' => 'private-one@example.test']);
        $savedByTwo = User::factory()->create(['name' => 'Private Client Two', 'email' => 'private-two@example.test']);
        $savedByOne->savedLawyers()->attach($lawyer);
        $savedByTwo->savedLawyers()->attach($lawyer);

        $this->actingAs($lawyerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertRedirect(route('lawyer.dashboard'));

        $this->get(route('lawyer.dashboard'))
            ->assertOk()
            ->assertSee('Lawyer workspace')
            ->assertSee('Saved by clients')
            ->assertSee('2')
            ->assertSee('Their identities remain private')
            ->assertDontSee('Private Client One')
            ->assertDontSee('private-one@example.test')
            ->assertSee('href="'.route('lawyer.dashboard').'"', false)
            ->assertDontSee('href="'.route('lawyers.index').'"', false)
            ->assertDontSee('href="'.route('questionnaire').'"', false);

        $this->withSession(['locale' => 'sq'])
            ->get(route('lawyer.dashboard'))
            ->assertOk()
            ->assertSee('Interesi i klientëve')
            ->assertSee('Të ruajtur nga klientët')
            ->assertDontSee('app.ui.');

        $this->get(route('lawyers.index'))->assertRedirect(route('lawyer.dashboard'));
    }

    public function test_lawyer_workspace_pages_show_only_clients_and_messages_from_their_consultation_requests(): void
    {
        $lawyerUser = User::factory()->create(['role' => 'lawyer']);
        $lawyer = $this->createLawyer(['user_id' => $lawyerUser->id, 'is_demo' => false]);
        $otherLawyer = $this->createLawyer();
        $client = User::factory()->create(['name' => 'Arta Client', 'email' => 'arta-client@example.test']);
        $otherClient = User::factory()->create(['name' => 'Other Client', 'email' => 'other-client@example.test']);
        $consultation = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'I need help reviewing a family agreement.',
            'status' => 'pending',
        ]);
        $otherConsultation = ConsultationRequest::create([
            'user_id' => $otherClient->id,
            'lawyer_id' => $otherLawyer->id,
            'message' => 'This private request belongs to another lawyer.',
            'status' => 'pending',
        ]);

        $this->actingAs($lawyerUser)->withSession(['locale' => 'en']);

        foreach ([
            ['lawyer.appointments', 'I need help reviewing a family agreement.'],
            ['lawyer.clients', 'arta-client@example.test'],
            ['lawyer.messages', 'I need help reviewing a family agreement.'],
        ] as [$routeName, $expectedContent]) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee($expectedContent)
                ->assertDontSee('other-client@example.test')
                ->assertDontSee('This private request belongs to another lawyer.');
        }

        $this->get(route('lawyer.reviews'))
            ->assertOk()
            ->assertSee('No client reviews yet')
            ->assertDontSee('★★★★★');

        $this->get(route('lawyer.settings'))
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee('name="new_password"', false);

        $this->patch(route('lawyer.appointments.status', $consultation), ['status' => 'accepted'])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseHas('consultation_requests', [
            'id' => $consultation->id,
            'status' => 'accepted',
        ]);

        $this->patch(route('lawyer.appointments.status', $otherConsultation), ['status' => 'declined'])
            ->assertNotFound();
    }

    public function test_lawyers_can_update_account_settings_with_current_password_confirmation(): void
    {
        $lawyer = User::factory()->create(['role' => 'lawyer', 'password' => Hash::make('password')]);

        $this->actingAs($lawyer)
            ->withSession(['locale' => 'en'])
            ->put(route('lawyer.settings.update'), [
                'name' => 'New Lawyer Name',
                'email' => 'new-lawyer@example.test',
                'current_password' => 'password',
                'new_password' => 'a-new-secure-password',
                'new_password_confirmation' => 'a-new-secure-password',
            ])
            ->assertRedirect(route('lawyer.settings'))
            ->assertSessionHas('status');

        $this->assertSame('New Lawyer Name', $lawyer->fresh()->name);
        $this->assertSame('new-lawyer@example.test', $lawyer->fresh()->email);
        $this->assertTrue(Hash::check('a-new-secure-password', $lawyer->fresh()->password));
    }

    public function test_demo_lawyer_profiles_use_albanian_names_and_remain_marked_as_demo(): void
    {
        $realLawyer = $this->createLawyer([
            'slug' => 'jordan-bennett',
            'name' => 'Existing Real Profile',
            'is_demo' => false,
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('lawyers', [
            'id' => $realLawyer->id,
            'name' => 'Existing Real Profile',
            'is_demo' => false,
        ]);

        foreach (['Arta Krasniqi', 'Blerim Hoxha', 'Elira Gashi', 'Dritan Berisha', 'Mira Kelmendi', 'Arben Leka'] as $name) {
            $this->assertDatabaseHas('lawyers', [
                'name' => $name,
                'is_demo' => true,
                'verification_status' => 'approved',
            ]);
        }
    }

    public function test_sign_up_offers_separate_client_and_lawyer_registration_forms(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('register'))
            ->assertOk()
            ->assertSee('Client account')
            ->assertSee('Lawyer account');

        $this->get(route('register', 'client'))
            ->assertOk()
            ->assertSee('Creating a')
            ->assertSee('client');

        $this->get(route('register', 'lawyer'))
            ->assertOk()
            ->assertSee('Creating a')
            ->assertSee('lawyer');
    }

    public function test_directory_search_filters_by_specialization_location_language_and_price(): void
    {
        $this->createLawyer([
            'name' => 'Amina Hassan',
            'specialization' => 'Immigration Law',
            'city' => 'Washington, DC',
            'languages' => ['English', 'Arabic'],
            'consultation_fee' => 150,
        ]);
        $this->createLawyer([
            'name' => 'Jordan Bennett',
            'specialization' => 'Family and Divorce Law',
            'city' => 'New York, NY',
            'languages' => ['English'],
            'consultation_fee' => 180,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->withSession(['locale' => 'en'])
            ->get(route('lawyers.index', [
                'q' => 'immigration',
                'specialization' => 'Immigration Law',
                'location' => 'Washington',
                'language' => 'Arabic',
                'max_price' => 150,
            ]))
            ->assertOk()
            ->assertSee('Amina Hassan')
            ->assertDontSee('Jordan Bennett');
    }

    public function test_issue_search_understands_phrases_that_include_lawyer_as_a_search_term(): void
    {
        $lawyer = $this->createLawyer([
            'name' => 'Jordan Bennett',
            'title' => 'Family Law Attorney',
            'specialization' => 'Family and Divorce Law',
            'summary' => 'Support through family law and divorce matters.',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->withSession(['locale' => 'en'])
            ->get(route('lawyers.index', ['q' => 'divorce lawyer']))
            ->assertOk()
            ->assertSee($lawyer->name);
    }

    public function test_zero_consultation_fee_is_displayed_and_matches_a_zero_price_filter(): void
    {
        $lawyer = $this->createLawyer(['consultation_fee' => 0]);

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->withSession(['locale' => 'en'])
            ->get(route('lawyers.index', ['max_price' => 0]))
            ->assertOk()
            ->assertSee($lawyer->name)
            ->assertSee('From $0');

        $this->get(route('lawyers.show', $lawyer))
            ->assertOk()
            ->assertSee('$0');
    }

    public function test_consultation_requires_login_then_saves_a_real_request(): void
    {
        $lawyer = $this->createLawyer();
        $client = User::factory()->create(['role' => 'client']);

        $this->get(route('consultations.create', $lawyer))
            ->assertRedirect(route('login'));

        $this->withSession(['url.intended' => route('consultations.create', $lawyer)])
            ->post(route('login.store'), [
                'email' => $client->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('consultations.create', $lawyer));

        $appointmentAt = now()->addDay()->format('Y-m-d\TH:i');
        $this->post(route('consultations.store', $lawyer), [
            'message' => 'I would like to discuss my matter and learn about the next steps.',
            'appointment_at' => $appointmentAt,
        ])->assertRedirect(route('client.dashboard'));

        $this->assertDatabaseHas('consultation_requests', [
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'status' => 'pending',
        ]);
        $this->assertNotNull(ConsultationRequest::firstOrFail()->appointment_at);
        $this->assertSame(1, ConsultationRequest::count());

        $secondClient = User::factory()->create(['role' => 'client']);
        $secondRequest = ConsultationRequest::create([
            'user_id' => $secondClient->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'I need to discuss a separate legal matter soon.',
            'appointment_at' => $appointmentAt,
        ]);
        $lawyerUser = User::factory()->create(['role' => 'lawyer']);
        $lawyer->update(['user_id' => $lawyerUser->id]);

        $this->actingAs($lawyerUser)
            ->patch(route('lawyer.appointments.status', ConsultationRequest::firstOrFail()), ['status' => 'accepted'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->patch(route('lawyer.appointments.status', $secondRequest), ['status' => 'accepted'])
            ->assertSessionHasErrors('status');

        $this->actingAs($client)
            ->withSession(['locale' => 'en'])
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('Confirmed by the lawyer');
    }

    public function test_consultation_request_requires_a_future_preferred_appointment_time(): void
    {
        $lawyer = $this->createLawyer();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->from(route('consultations.create', $lawyer))
            ->post(route('consultations.store', $lawyer), [
                'message' => 'I would like to discuss my matter and learn about the next steps.',
                'appointment_at' => now()->subDay()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('consultations.create', $lawyer))
            ->assertSessionHasErrors('appointment_at');

        $this->assertSame(0, ConsultationRequest::count());
    }

    public function test_clients_and_their_lawyers_can_message_privately_but_other_users_cannot(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $lawyerUser = User::factory()->create(['role' => 'lawyer']);
        $lawyer = $this->createLawyer(['user_id' => $lawyerUser->id, 'is_demo' => false]);
        $otherClient = User::factory()->create(['role' => 'client']);
        $otherLawyerUser = User::factory()->create(['role' => 'lawyer']);
        $otherLawyer = $this->createLawyer(['user_id' => $otherLawyerUser->id, 'is_demo' => false]);
        $consultation = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'I need help reviewing a family agreement.',
            'status' => 'pending',
        ]);

        $this->actingAs($client)->withSession(['locale' => 'en'])
            ->get(route('client.messages'))
            ->assertOk()
            ->assertSee($lawyer->name)
            ->assertSee(route('consultations.messages', $consultation), false);

        $this->post(route('consultations.messages.store', $consultation), ['body' => 'Thank you for contacting me.'])
            ->assertRedirect(route('consultations.messages', $consultation));
        $this->assertDatabaseHas('conversation_messages', [
            'consultation_request_id' => $consultation->id,
            'sender_id' => $client->id,
            'body' => 'Thank you for contacting me.',
        ]);

        $this->get(route('consultations.messages', $consultation))
            ->assertOk()
            ->assertSee('I need help reviewing a family agreement.')
            ->assertSee('Thank you for contacting me.');

        $this->actingAs($lawyerUser)
            ->get(route('consultations.messages', $consultation))
            ->assertOk()
            ->assertSee($client->name);

        $this->post(route('consultations.messages.store', $consultation), ['body' => 'I can discuss this with you.'])
            ->assertRedirect();
        $this->assertDatabaseHas('conversation_messages', [
            'consultation_request_id' => $consultation->id,
            'sender_id' => $lawyerUser->id,
            'body' => 'I can discuss this with you.',
        ]);

        $this->actingAs($otherClient)
            ->get(route('consultations.messages', $consultation))
            ->assertForbidden();
        $this->post(route('consultations.messages.store', $consultation), ['body' => 'Unauthorized message'])
            ->assertForbidden();

        $this->actingAs($otherLawyerUser)
            ->get(route('consultations.messages', $consultation))
            ->assertForbidden();
    }

    public function test_only_the_consultation_client_can_submit_one_review_after_completion(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $lawyer = $this->createLawyer();
        $completed = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'I need help with this completed consultation.',
            'status' => 'completed',
        ]);
        $pending = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'I need help with this ongoing consultation.',
            'status' => 'pending',
        ]);

        $this->actingAs($otherClient)
            ->post(route('consultations.review.store', $completed), ['rating' => 5])
            ->assertNotFound();
        $this->actingAs($client)
            ->post(route('consultations.review.store', $pending), ['rating' => 5])
            ->assertForbidden();

        $this->post(route('consultations.review.store', $completed), [
            'rating' => 4,
            'comment' => 'Clear and helpful communication.',
        ])->assertRedirect(route('lawyers.show', $lawyer));

        $this->assertDatabaseHas('lawyer_reviews', [
            'consultation_request_id' => $completed->id,
            'lawyer_id' => $lawyer->id,
            'user_id' => $client->id,
            'rating' => 4,
        ]);

        $this->get(route('lawyers.show', $lawyer))
            ->assertOk()
            ->assertSee('4.0')
            ->assertSee('Clear and helpful communication.')
            ->assertDontSee($client->name);

        $this->post(route('consultations.review.store', $completed), ['rating' => 3])
            ->assertStatus(409);

        $this->assertSame(1, LawyerReview::where('consultation_request_id', $completed->id)->count());
    }

    public function test_client_can_save_a_lawyer_and_view_their_saved_profiles(): void
    {
        $lawyer = $this->createLawyer();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->withSession(['locale' => 'en'])
            ->get(route('lawyers.save.confirm', $lawyer))
            ->assertOk()
            ->assertSee('Save '.$lawyer->name);

        $this->post(route('lawyers.save', $lawyer))
            ->assertRedirect(route('lawyers.show', $lawyer));

        $this->assertDatabaseHas('saved_lawyers', [
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
        ]);

        $this->get(route('lawyers.saved'))->assertOk()->assertSee($lawyer->name);
    }

    public function test_lawyer_accounts_can_create_profiles_but_cannot_access_client_actions(): void
    {
        $lawyerUser = User::factory()->create(['role' => 'lawyer']);

        $this->actingAs($lawyerUser)
            ->put(route('lawyer.profile.update'), [
                'name' => 'Casey Reed',
                'title' => 'Attorney at Law',
                'specialization' => 'Contract Law',
                'city' => 'Boston, MA',
                'years_experience' => 8,
                'languages' => 'English, French',
                'summary' => 'Clear legal support for contract matters.',
                'biography' => 'Casey provides practical guidance for contract matters and helps clients understand their legal options.',
                'qualifications' => 'Commercial contract practice.',
                'education' => 'Juris Doctor',
                'consultation_fee' => 125,
            ])
            ->assertRedirect(route('lawyer.dashboard'));

        $this->assertDatabaseHas('lawyers', [
            'user_id' => $lawyerUser->id,
            'name' => 'Casey Reed',
            'email' => null,
            'verified_at' => null,
            'is_demo' => false,
        ]);

        $this->get(route('lawyers.show', $lawyerUser->fresh()->lawyerProfile))
            ->assertNotFound();

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('lawyer.dashboard'))->assertForbidden();

        foreach (['lawyer.appointments', 'lawyer.clients', 'lawyer.messages', 'lawyer.reviews', 'lawyer.settings'] as $routeName) {
            $this->get(route($routeName))->assertForbidden();
        }

        $this->put(route('lawyer.settings.update'), [])->assertForbidden();
    }

    public function test_login_rejects_credentials_submitted_for_the_wrong_account_type(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->from(route('login', 'lawyer'))
            ->post(route('login.store'), [
                'email' => $client->email,
                'password' => 'password',
                'role' => 'lawyer',
            ])
            ->assertRedirect(route('login', 'lawyer'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_hashes_password_and_assigns_lawyer_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Riley Morgan',
            'email' => 'riley@example.test',
            'role' => 'lawyer',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertRedirect(route('lawyer.profile.edit'));

        $user = User::where('email', 'riley@example.test')->firstOrFail();

        $this->assertSame('lawyer', $user->role);
        $this->assertTrue(Hash::check('secure-password', $user->password));
    }

    private function createLawyer(array $attributes = []): Lawyer
    {
        return Lawyer::create([
            'slug' => fake()->unique()->slug(),
            'name' => 'Taylor Morgan',
            'title' => 'Attorney at Law',
            'specialization' => 'Criminal Law',
            'city' => 'Austin, TX',
            'years_experience' => 12,
            'languages' => ['English'],
            'summary' => 'Thoughtful legal guidance for complex matters.',
            'biography' => 'Taylor Morgan helps clients understand their legal options and take informed next steps.',
            'is_demo' => true,
            'verification_status' => 'approved',
            'verified_at' => now(),
            ...$attributes,
        ]);
    }
}
