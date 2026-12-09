<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\AdminNotification;
use App\Models\ConsultationRequest;
use App\Models\Lawyer;
use App\Models\LawyerDocument;
use App\Models\Specialization;
use App\Models\User;
use App\Services\AdminManagementActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminManagementController extends Controller
{
    public function storeLawyer(Request $request): RedirectResponse
    {
        $this->authorizeSection($request, 'lawyers');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'title' => ['required', 'string', 'max:120'],
            'specialization' => ['required', 'string', Rule::exists('specializations', 'name')],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'languages' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:1000'],
            'biography' => ['required', 'string', 'max:10000'],
            'qualifications' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:255'],
            'consultation_fee' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'verification_status' => ['required', Rule::in(['pending', 'approved', 'rejected', 'documents_requested'])],
            'account_status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'is_featured' => ['nullable', 'boolean'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'credential' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        [$user, $lawyer] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'],
                'role' => 'lawyer',
                'password' => Hash::make($data['password']),
                'is_active' => $data['account_status'] === 'active',
            ]);

            $lawyer = Lawyer::create([
                ...$this->lawyerData($data),
                'user_id' => $user->id,
                'slug' => $this->uniqueSlug($data['name']),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'],
                'verification_status' => $data['verification_status'],
                'verified_at' => $data['verification_status'] === 'approved' ? now() : null,
                'account_status' => $data['account_status'],
                'is_featured' => $data['is_featured'] ?? false,
                'languages' => $this->languages($data['languages']),
            ]);

            return [$user, $lawyer];
        });

        $this->storeDocument($request, $lawyer);
        $this->storeProfilePicture($request, $lawyer);
        $this->audit($request, 'lawyer_created', $lawyer, [], [
            'user_id' => $user->id,
            'name' => $lawyer->name,
            'email' => $lawyer->email,
            'specialization' => $lawyer->specialization,
        ]);

        return back()->with('status', __('admin.flash.lawyer_created'));
    }

    public function updateLawyer(Request $request, Lawyer $lawyer): RedirectResponse
    {
        $this->authorizeSection($request, 'lawyers');
        abort_unless($lawyer->user, 409, 'This legacy profile has no linked sign-in account.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($lawyer->user_id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:120'],
            'specialization' => ['required', 'string', Rule::exists('specializations', 'name')],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'languages' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:1000'],
            'biography' => ['required', 'string', 'max:10000'],
            'qualifications' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:255'],
            'consultation_fee' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'account_status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'is_featured' => ['nullable', 'boolean'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'credential' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $old = [
            'name' => $lawyer->name,
            'email' => $lawyer->email,
            'city' => $lawyer->city,
            'specialization' => $lawyer->specialization,
            'account_status' => $lawyer->account_status,
        ];

        DB::transaction(function () use ($data, $lawyer): void {
            $lawyer->user->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'],
                'is_active' => $data['account_status'] === 'active',
            ]);
            $lawyer->update([
                ...$this->lawyerData($data),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'],
                'account_status' => $data['account_status'],
                'is_featured' => $data['is_featured'] ?? false,
                'languages' => $this->languages($data['languages']),
            ]);
        });

        $this->storeDocument($request, $lawyer);
        $this->storeProfilePicture($request, $lawyer);
        $this->audit($request, 'lawyer_updated', $lawyer, $old, [
            'name' => $lawyer->name,
            'email' => $lawyer->email,
            'city' => $lawyer->city,
            'specialization' => $lawyer->specialization,
            'account_status' => $lawyer->account_status,
        ]);
        if ($old['account_status'] !== $lawyer->account_status) {
            AdminNotification::notifyAdministrators(
                ['reports'],
                'Lawyer account status changed',
                $lawyer->name.' account status is now '.$lawyer->account_status.'.',
                $lawyer,
            );
        }

        return back()->with('status', __('admin.flash.lawyer_updated'));
    }

    public function deleteLawyer(Request $request, Lawyer $lawyer, AdminManagementActionService $actions): RedirectResponse
    {
        $this->authorizeSection($request, 'lawyers');
        $actions->deleteLawyer($request, $lawyer);

        return back()->with('status', __('admin.flash.lawyer_deactivated'));
    }

    public function verifyLawyer(Request $request, Lawyer $lawyer, AdminManagementActionService $actions): RedirectResponse
    {
        $this->authorizeSection($request, 'verifications');
        $data = $request->validate([
            'verification_status' => ['required', Rule::in(['approved', 'rejected', 'documents_requested', 'pending'])],
            'verification_notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $actions->verifyLawyer($request, $lawyer, $data);

        return back()->with('status', __('admin.flash.verification_saved'));
    }

    public function storeCredential(Request $request, Lawyer $lawyer): RedirectResponse
    {
        $this->authorizeSection($request, 'verifications');
        $request->validate(['credential' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        $this->storeDocument($request, $lawyer);

        return back()->with('status', __('admin.flash.credential_uploaded'));
    }

    public function credential(Request $request, Lawyer $lawyer, LawyerDocument $document): StreamedResponse
    {
        $this->authorizeSection($request, 'verifications');
        abort_unless($document->lawyer_id === $lawyer->id && Storage::disk('local')->exists($document->file_path), 404);
        $extension = pathinfo($document->original_name, PATHINFO_EXTENSION);
        $filename = Str::slug(pathinfo($document->original_name, PATHINFO_FILENAME)).($extension ? '.'.$extension : '');

        return Storage::disk('local')->download($document->file_path, $filename);
    }

    public function storeClient(Request $request): RedirectResponse
    {
        $this->authorizeSection($request, 'clients');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $client = User::create([...$data, 'role' => 'client', 'password' => Hash::make($data['password'])]);
        $this->audit($request, 'client_created', $client, [], ['name' => $client->name, 'email' => $client->email]);

        return back()->with('status', __('admin.flash.client_created'));
    }

    public function updateClient(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSection($request, 'clients');
        abort_unless($user->role === 'client', 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);
        $old = $user->only(['name', 'email', 'phone', 'city', 'is_active']);
        $user->update($data);
        $this->audit($request, 'client_updated', $user, $old, $data);
        if ((bool) $old['is_active'] !== (bool) $user->is_active) {
            AdminNotification::notifyAdministrators(
                ['reports'],
                'Client account status changed',
                $user->name.' account is '.($user->is_active ? 'active' : 'suspended').'.',
                $user,
            );
        }

        return back()->with('status', __('admin.flash.client_updated'));
    }

    public function deleteClient(Request $request, User $user, AdminManagementActionService $actions): RedirectResponse
    {
        $this->authorizeSection($request, 'clients');
        abort_unless($user->role === 'client', 404);
        $actions->deleteClient($request, $user);

        return back()->with('status', __('admin.flash.client_deactivated'));
    }

    public function updateAppointment(Request $request, ConsultationRequest $consultationRequest, AdminManagementActionService $actions): RedirectResponse
    {
        $this->authorizeSection($request, 'appointments');
        $data = $request->validate([
            'appointment_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['pending', 'accepted', 'completed', 'declined', 'cancelled'])],
        ]);
        $actions->updateAppointment($request, $consultationRequest, $data);

        return back()->with('status', __('admin.flash.appointment_updated'));
    }

    public function deleteAppointment(Request $request, ConsultationRequest $consultationRequest, AdminManagementActionService $actions): RedirectResponse
    {
        $this->authorizeSection($request, 'appointments');
        $actions->deleteAppointment($request, $consultationRequest);

        return back()->with('status', __('admin.flash.appointment_archived'));
    }

    public function storeSpecialization(Request $request): RedirectResponse
    {
        $this->authorizeSection($request, 'specializations');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:specializations,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $specialization = Specialization::create([...$data, 'slug' => $this->uniqueSpecializationSlug($data['name'])]);
        $this->audit($request, 'specialization_created', $specialization, [], $data);

        return back()->with('status', __('admin.flash.specialization_created'));
    }

    public function updateSpecialization(Request $request, Specialization $specialization): RedirectResponse
    {
        $this->authorizeSection($request, 'specializations');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('specializations', 'name')->ignore($specialization->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $old = $specialization->only(['name', 'description']);
        DB::transaction(function () use ($data, $specialization, $old): void {
            Lawyer::withTrashed()->where('specialization', $old['name'])->update(['specialization' => $data['name']]);
            $specialization->update([...$data, 'slug' => $this->uniqueSpecializationSlug($data['name'], $specialization->id)]);
        });
        $this->audit($request, 'specialization_updated', $specialization, $old, $data);

        return back()->with('status', __('admin.flash.specialization_updated'));
    }

    public function deleteSpecialization(Request $request, Specialization $specialization): RedirectResponse
    {
        $this->authorizeSection($request, 'specializations');
        abort_if(Lawyer::withTrashed()->where('specialization', $specialization->name)->exists(), 409, 'A specialization assigned to a lawyer cannot be deleted.');
        $old = $specialization->only(['name', 'description']);
        $specialization->delete();
        $this->audit($request, 'specialization_deleted', $specialization, $old, []);

        return back()->with('status', __('admin.flash.specialization_deleted'));
    }

    public function storeAdministrator(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'moderator'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'admin_permissions' => ['nullable', 'array'],
            'admin_permissions.*' => ['string', Rule::in(['dashboard', 'lawyers', 'clients', 'appointments', 'verifications', 'specializations', 'reports'])],
        ]);
        $admin = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'admin_permissions' => $data['role'] === 'admin' ? array_values(array_unique($data['admin_permissions'] ?? [])) : [],
            'is_active' => true,
        ]);
        $this->audit($request, 'administrator_created', $admin, [], [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
            'admin_permissions' => $admin->admin_permissions,
        ]);

        return back()->with('status', __('admin.flash.administrator_created'));
    }

    public function updateAdministrator(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_unless(in_array($user->role, ['admin', 'moderator'], true), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'moderator'])],
            'is_active' => ['required', 'boolean'],
            'admin_permissions' => ['nullable', 'array'],
            'admin_permissions.*' => ['string', Rule::in(['dashboard', 'lawyers', 'clients', 'appointments', 'verifications', 'specializations', 'reports'])],
        ]);
        $old = $user->only(['name', 'email', 'role', 'is_active', 'admin_permissions']);
        $user->update([
            ...$data,
            'admin_permissions' => $data['role'] === 'admin' ? array_values(array_unique($data['admin_permissions'] ?? [])) : [],
        ]);
        $this->audit($request, 'administrator_updated', $user, $old, $user->only(['name', 'email', 'role', 'is_active', 'admin_permissions']));

        return back()->with('status', __('admin.flash.administrator_updated'));
    }

    public function toggleAdministrator(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_unless(in_array($user->role, ['admin', 'moderator'], true) && $user->id !== $request->user()->id, 404);
        $oldStatus = $user->is_active;
        $user->update(['is_active' => ! $oldStatus]);
        $this->audit($request, 'administrator_status_changed', $user, ['is_active' => $oldStatus], ['is_active' => $user->is_active]);

        return back()->with('status', __('admin.flash.administrator_access_updated'));
    }

    private function storeDocument(Request $request, Lawyer $lawyer): void
    {
        if (! $request->hasFile('credential')) {
            return;
        }

        $file = $request->file('credential');
        $path = $file->store('lawyer-credentials', 'local');
        abort_unless(is_string($path), 500, 'Credential document could not be stored.');

        $document = $lawyer->documents()->create([
            'uploaded_by' => $request->user()->id,
            'file_path' => $path,
            'original_name' => basename($file->getClientOriginalName()),
        ]);
        $this->audit($request, 'lawyer_credential_uploaded', $document, [], ['original_name' => $document->original_name]);
    }

    private function storeProfilePicture(Request $request, Lawyer $lawyer): void
    {
        if (! $request->hasFile('profile_picture')) {
            return;
        }

        $path = $request->file('profile_picture')->store('lawyer-profiles', 'public');
        abort_unless(is_string($path), 500, 'Profile picture could not be stored.');
        $oldPath = parse_url((string) $lawyer->photo_url, PHP_URL_PATH);
        if (is_string($oldPath) && Str::startsWith($oldPath, '/storage/lawyer-profiles/')) {
            Storage::disk('public')->delete(Str::after($oldPath, '/storage/'));
        }
        $lawyer->update(['photo_url' => '/storage/'.$path]);
    }

    private function lawyerData(array $data): array
    {
        return [
            'title' => $data['title'],
            'specialization' => $data['specialization'],
            'years_experience' => $data['years_experience'],
            'summary' => $data['summary'],
            'biography' => $data['biography'],
            'qualifications' => $data['qualifications'] ?? null,
            'education' => $data['education'] ?? null,
            'consultation_fee' => $data['consultation_fee'] ?? null,
        ];
    }

    private function languages(string $languages): array
    {
        return collect(explode(',', $languages))
            ->map(fn (string $language) => trim($language))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'lawyer';
        $candidate = $slug;
        $suffix = 2;

        while (Lawyer::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function uniqueSpecializationSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name) ?: 'specialization';
        $candidate = $slug;
        $suffix = 2;
        while (Specialization::query()->where('slug', $candidate)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function authorizeSection(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasAdminPermission($permission), 403);
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'super_admin', 403);
    }

    private function audit(Request $request, string $action, object $subject, array $old, array $new): void
    {
        AdminAuditLog::create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
        ]);
    }
}
