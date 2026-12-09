<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminNotification;
use App\Models\ConsultationRequest;
use App\Models\Lawyer;
use App\Models\LawyerDocument;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_require_an_active_administrator_and_permissions_are_enforced(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'admin_permissions' => ['lawyers']]);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasAdminPermission('lawyers'));
        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.lawyers.index'))
            ->assertOk()
            ->assertSee('Lawyer management');
        $this->get(route('admin.clients.index'))->assertForbidden();
        $this->post(route('admin.administrators.store'))->assertForbidden();

        $admin->update(['is_active' => false]);
        $this->get(route('admin.lawyers.index'))->assertForbidden();
    }

    public function test_administrator_login_is_separate_and_only_super_admin_can_assign_staff_access(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'password' => Hash::make('a-very-secure-password'),
        ]);
        $this->get(route('admin.login'))->assertOk()->assertSee('Hyrje si administrator');
        $this->post(route('login.store'), [
            'email' => $superAdmin->email,
            'password' => 'a-very-secure-password',
            'role' => 'administrator',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.administrators.store'), [
            'name' => 'Directory Reviewer',
            'email' => 'reviewer@example.test',
            'role' => 'admin',
            'password' => 'another-secure-password',
            'password_confirmation' => 'another-secure-password',
            'admin_permissions' => ['lawyers', 'verifications'],
        ])->assertRedirect();

        $reviewer = User::query()->where('email', 'reviewer@example.test')->firstOrFail();
        $this->assertSame(['lawyers', 'verifications'], $reviewer->admin_permissions);
        $this->assertTrue(Hash::check('another-secure-password', $reviewer->password));

        $this->post(route('logout'));
        $this->actingAs($reviewer)->put(route('admin.administrators.update', $reviewer), [
            'name' => 'Escalated Reviewer',
            'email' => $reviewer->email,
            'role' => 'admin',
            'is_active' => 1,
            'admin_permissions' => ['administrators'],
        ])->assertForbidden();
    }

    public function test_all_administration_sections_render_and_reports_export_csv(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin);

        foreach ([
            'admin.dashboard',
            'admin.lawyers.index',
            'admin.clients.index',
            'admin.appointments.index',
            'admin.verifications.index',
            'admin.specializations.index',
            'admin.administrators.index',
            'admin.activity.index',
            'admin.notifications.index',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertDontSee('admin.labels.')
                ->assertDontSee('admin.sections.')
                ->assertDontSee('admin.statuses.')
                ->assertDontSee('admin.layout.');
        }

        $this->get(route('admin.reports.export', 'clients'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_administrator_can_switch_between_albanian_and_english(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->withSession(['locale' => 'en'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Counsel')
            ->assertDontSee('CASELINE')
            ->assertSee('Registered lawyers')
            ->assertSee('Sign out')
            ->assertSee('admin-locale-switch');

        $this->from(route('admin.dashboard'))->post(route('language.switch'), ['locale' => 'sq'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Përmbledhje e platformës')
            ->assertSee('Avokatë të regjistruar')
            ->assertSee('Dil');

        $this->from(route('admin.dashboard'))->post(route('language.switch'), ['locale' => 'en'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Platform overview')
            ->assertSee('Registered lawyers');
    }

    public function test_admin_registration_sorting_experience_filter_and_suspension_totals(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $olderClient = User::factory()->create(['role' => 'client', 'name' => 'Older Client']);
        $newerClient = User::factory()->create(['role' => 'client', 'name' => 'Newer Client']);
        $olderClient->forceFill(['created_at' => now()->subDays(2)])->save();
        $newerClient->forceFill(['created_at' => now()->subDay()])->save();

        $olderLawyer = $this->createLawyer();
        $olderLawyer->forceFill([
            'name' => 'Older Lawyer',
            'created_at' => now()->subDays(2),
            'years_experience' => 12,
        ])->save();
        $newerLawyer = $this->createLawyer();
        $newerLawyer->forceFill([
            'name' => 'Newer Lawyer',
            'created_at' => now()->subDay(),
            'years_experience' => 18,
        ])->save();

        $inactiveLawyer = User::factory()->create(['role' => 'lawyer', 'is_active' => false]);
        $linkedSuspension = $this->createLawyer();
        $linkedSuspension->forceFill(['user_id' => $inactiveLawyer->id, 'account_status' => 'suspended'])->save();
        $this->createLawyer()->update(['account_status' => 'suspended']);
        User::factory()->create(['role' => 'client', 'is_active' => false]);

        $this->actingAs($superAdmin)
            ->get(route('admin.clients.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['Older Client', 'Newer Client']);

        $this->get(route('admin.lawyers.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['Older Lawyer', 'Newer Lawyer']);

        $this->get(route('admin.lawyers.index', ['experience' => 15]))
            ->assertOk()
            ->assertSee('Newer Lawyer')
            ->assertDontSee('Older Lawyer');

        $this->get(route('admin.dashboard'))->assertViewHas('stats', fn (array $stats) => $stats['suspended_accounts'] === 3);

        $suspensionReport = $this->get(route('admin.reports.export', 'suspensions'))->assertOk();
        $this->assertSame(4, substr_count($suspensionReport->streamedContent(), "\n"));
    }

    public function test_registrations_and_repeated_failed_sign_ins_create_private_notifications(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->post(route('register.store'), [
            'name' => 'New Client',
            'email' => 'new-client@example.test',
            'role' => 'client',
            'password' => 'a-very-secure-password',
            'password_confirmation' => 'a-very-secure-password',
        ])->assertRedirect(route('client.dashboard'));

        $registrationAlert = AdminNotification::query()->where('title', 'New client registration')->firstOrFail();
        $this->assertSame($superAdmin->id, $registrationAlert->recipient_id);

        auth()->logout();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), ['email' => 'missing@example.test', 'password' => 'wrong-password']);
        }

        $this->assertDatabaseHas('admin_notifications', [
            'recipient_id' => $superAdmin->id,
            'title' => 'Suspicious sign-in activity',
        ]);
        $this->actingAs($superAdmin)
            ->withSession(['locale' => 'sq'])
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Regjistrim i ri i klientit')
            ->assertSee('New Client krijoi një llogari klienti.')
            ->assertSee('Klientët')
            ->assertDontSee('New client registration')
            ->assertDontSee('created a client account');
        $this->patch(route('admin.notifications.read', $registrationAlert))->assertRedirect();
        $this->assertNotNull($registrationAlert->fresh()->read_at);
    }

    public function test_super_admin_dashboard_uses_database_totals_and_admin_actions_are_audited(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $lawyer = $this->createLawyer();
        ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'Please advise me about a contract.',
            'status' => 'pending',
        ]);

        $this->actingAs($superAdmin)->withSession(['locale' => 'en'])->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Registered lawyers')
            ->assertSee('Pending appointments')
            ->assertSee('Recent activity')
            ->assertSee('1', false);

        $this->put(route('admin.clients.update', $client), [
            'name' => 'Updated Client',
            'email' => $client->email,
            'phone' => '044000000',
            'city' => 'Pristina',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $client->id, 'name' => 'Updated Client', 'city' => 'Pristina']);
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'client_updated',
            'subject_id' => $client->id,
        ]);
    }

    public function test_super_admin_can_create_review_and_publish_a_lawyer_profile(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->post(route('admin.lawyers.store'), [
            'name' => 'Ariana Berisha',
            'email' => 'ariana@example.test',
            'phone' => '044111222',
            'city' => 'Pristina',
            'password' => 'a-very-secure-password',
            'password_confirmation' => 'a-very-secure-password',
            'title' => 'Civil Law Attorney',
            'specialization' => 'Criminal Law',
            'years_experience' => 8,
            'languages' => 'Albanian, English',
            'summary' => 'Experienced counsel for civil matters.',
            'biography' => 'Ariana has significant experience helping clients resolve complex legal disputes.',
            'qualifications' => 'Bar admission',
            'education' => 'University of Pristina',
            'verification_status' => 'pending',
            'account_status' => 'active',
        ])->assertRedirect();

        $lawyer = Lawyer::query()->where('email', 'ariana@example.test')->firstOrFail();
        $this->assertSame('pending', $lawyer->verification_status);
        $this->assertDatabaseHas('users', ['email' => 'ariana@example.test', 'role' => 'lawyer']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'lawyer_created', 'subject_id' => $lawyer->id]);

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('lawyers.index'))->assertOk()->assertDontSee('Ariana Berisha');
        $this->actingAs($superAdmin)->patch(route('admin.lawyers.verification', $lawyer), [
            'verification_status' => 'approved',
            'verification_notes' => 'Credentials reviewed.',
        ])->assertRedirect();
        $this->assertNotNull($lawyer->fresh()->verified_at);

        $this->actingAs($client)->get(route('lawyers.index'))->assertOk()->assertSee('Ariana Berisha');
    }

    public function test_credentials_are_private_and_soft_deleting_an_appointment_preserves_records(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $lawyer = $this->createLawyer();
        $client = User::factory()->create(['role' => 'client']);
        $appointment = ConsultationRequest::create([
            'user_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'message' => 'Please review this agreement.',
            'status' => 'pending',
        ]);

        $this->actingAs($superAdmin)->post(route('admin.lawyers.credentials.store', $lawyer), [
            'credential' => UploadedFile::fake()->create('bar-license.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $document = LawyerDocument::query()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('admin.lawyers.credential', [$lawyer, $document]))->assertOk();

        $this->delete(route('admin.appointments.destroy', $appointment))->assertRedirect();
        $this->assertSoftDeleted('consultation_requests', ['id' => $appointment->id]);
        $this->assertDatabaseHas('consultation_requests', ['id' => $appointment->id, 'message' => 'Please review this agreement.']);
        $this->assertTrue(AdminAuditLog::query()->where('action', 'appointment_soft_deleted')->exists());
    }

    public function test_lawyer_applicants_can_submit_private_credentials_for_admin_review(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $lawyerUser = User::factory()->create(['role' => 'lawyer']);

        $this->actingAs($lawyerUser)->put(route('lawyer.profile.update'), [
            'name' => 'Applicant Lawyer',
            'title' => 'Attorney at Law',
            'specialization' => 'Criminal Law',
            'city' => 'Pristina',
            'years_experience' => 5,
            'languages' => 'Albanian, English',
            'summary' => 'Legal representation and practical guidance.',
            'biography' => 'Applicant Lawyer provides practical legal advice to clients across Kosovo.',
            'credential' => UploadedFile::fake()->create('bar-admission.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('lawyer.dashboard'));

        $profile = $lawyerUser->lawyerProfile()->firstOrFail();
        $document = LawyerDocument::query()->where('lawyer_id', $profile->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertSame($lawyerUser->id, $document->uploaded_by);

        $this->actingAs($superAdmin)->get(route('admin.verifications.index'))
            ->assertOk()
            ->assertSee('bar-admission.pdf');
        $this->get(route('admin.lawyers.credential', [$profile, $document]))->assertOk();
        $this->assertDatabaseHas('admin_notifications', [
            'recipient_id' => $superAdmin->id,
            'title' => 'Lawyer verification requested',
        ]);
    }

    public function test_specialization_rename_updates_profiles_and_in_use_specializations_cannot_be_deleted(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $lawyer = $this->createLawyer();
        $specialization = Specialization::query()->where('name', 'Criminal Law')->firstOrFail();
        $this->actingAs($superAdmin)->put(route('admin.specializations.update', $specialization), [
            'name' => 'Criminal Defence',
            'description' => 'Criminal law services.',
        ])->assertRedirect();

        $this->assertSame('Criminal Defence', $lawyer->fresh()->specialization);
        $this->get(route('specializations'))->assertOk()->assertSee('Criminal Defence');
        $this->delete(route('admin.specializations.destroy', $specialization->fresh()))->assertStatus(409);
    }

    private function createLawyer(): Lawyer
    {
        return Lawyer::create([
            'slug' => fake()->unique()->slug(),
            'name' => 'Taylor Morgan',
            'title' => 'Attorney at Law',
            'specialization' => 'Criminal Law',
            'city' => 'Pristina',
            'years_experience' => 12,
            'languages' => ['Albanian', 'English'],
            'summary' => 'Experienced legal counsel.',
            'biography' => 'Taylor helps clients understand legal options and take informed next steps.',
            'verification_status' => 'approved',
            'verified_at' => now(),
            'account_status' => 'active',
        ]);
    }
}
