<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\ConsultationRequest;
use App\Models\ConversationMessage;
use App\Models\Lawyer;
use App\Models\LawyerDocument;
use App\Models\LawyerReview;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function consultationForm(Lawyer $lawyer): View
    {
        abort_unless(auth()->user()->role === 'client', 403);
        abort_unless(Lawyer::query()->publiclyVisible()->whereKey($lawyer->getKey())->exists(), 404);

        return view('account.consultation', compact('lawyer'));
    }

    public function storeConsultation(Request $request, Lawyer $lawyer): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'client', 403);
        abort_unless(Lawyer::query()->publiclyVisible()->whereKey($lawyer->getKey())->exists(), 404);

        $data = $request->validate([
            'message' => ['required', 'string', 'min:20', 'max:5000'],
            'appointment_at' => ['required', 'date', 'after:now'],
        ]);

        $consultation = ConsultationRequest::create([
            'user_id' => $request->user()->id,
            'lawyer_id' => $lawyer->id,
            'message' => $data['message'],
            'appointment_at' => $data['appointment_at'],
        ]);
        AdminNotification::notifyAdministrators(
            ['appointments'],
            'New appointment request',
            $request->user()->name.' requested an appointment with '.$lawyer->name.'.',
            $consultation,
        );

        return redirect()->route('client.dashboard')->with('status', __('app.ui.consultation_saved_success'));
    }

    public function saveConfirmation(Lawyer $lawyer): View
    {
        abort_unless(auth()->user()->role === 'client', 403);
        abort_unless(Lawyer::query()->publiclyVisible()->whereKey($lawyer->getKey())->exists(), 404);

        return view('account.save-confirmation', compact('lawyer'));
    }

    public function saveLawyer(Request $request, Lawyer $lawyer): RedirectResponse
    {
        abort_unless($request->user()->role === 'client', 403);
        abort_unless(Lawyer::query()->publiclyVisible()->whereKey($lawyer->getKey())->exists(), 404);

        $request->user()->savedLawyers()->syncWithoutDetaching([$lawyer->id]);

        return redirect()->route('lawyers.show', $lawyer)->with('status', __('app.ui.lawyer_saved_success'));
    }

    public function savedLawyers(Request $request): View
    {
        abort_unless($request->user()->role === 'client', 403);

        return view('directory.index', [
            'lawyers' => $request->user()->savedLawyers()->getQuery()->publiclyVisible()->paginate(9),
            'categories' => DirectoryController::categories(),
            'filters' => [],
            'pageTitle' => __('app.saved_lawyers_title'),
        ]);
    }

    public function compareSavedLawyers(Request $request): View
    {
        abort_unless($request->user()->role === 'client', 403);

        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(3)
            ->all();

        $lawyers = $request->user()->savedLawyers()->getQuery()->publiclyVisible()->whereIn('lawyers.id', $ids)->get();

        return view('account.compare-lawyers', [
            'lawyers' => $lawyers,
            'savedLawyers' => $request->user()->savedLawyers()->getQuery()->publiclyVisible()->latest()->take(6)->get(),
        ]);
    }

    public function clientDashboard(Request $request): View
    {
        abort_unless($request->user()->role === 'client', 403);

        $savedLawyers = $request->user()->savedLawyers()->latest()->take(3)->get();
        $recentRequests = ConsultationRequest::query()
            ->with(['lawyer', 'review'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->take(4)
            ->get();

        return view('account.client-dashboard', [
            'savedLawyers' => $savedLawyers,
            'recentRequests' => $recentRequests,
            'recommendations' => array_slice(DirectoryController::categories(), 0, 4),
        ]);
    }

    public function dashboard(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);
        $profile = $request->user()->lawyerProfile;

        return view('account.dashboard', [
            'profile' => $profile,
            'profileScore' => app(\App\Services\ProfileImprovementAssistant::class)->score($profile),
            'requests' => $profile?->consultationRequests()->with('user')->latest()->take(5)->get() ?? collect(),
            'savedByClientsCount' => $profile?->savedBy()->count() ?? 0,
        ]);
    }

    public function appointments(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        return view('account.lawyer-appointments', [
            'appointments' => $request->user()->lawyerProfile
                ?->consultationRequests()
                ->with('user')
                ->latest()
                ->paginate(12) ?? ConsultationRequest::query()->whereRaw('1 = 0')->paginate(12),
        ]);
    }

    public function clients(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);
        $profileId = $request->user()->lawyerProfile?->id;

        $clients = User::query()
            ->whereHas('consultationRequests', fn ($query) => $query->where('lawyer_id', $profileId ?? 0))
            ->withCount(['consultationRequests as lawyer_requests_count' => fn ($query) => $query->where('lawyer_id', $profileId ?? 0)])
            ->with(['consultationRequests' => fn ($query) => $query->where('lawyer_id', $profileId ?? 0)->latest()->limit(1)])
            ->orderBy('name')
            ->paginate(12);

        return view('account.lawyer-clients', compact('clients'));
    }

    public function messages(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        return view('account.lawyer-messages', [
            'messages' => $request->user()->lawyerProfile
                ?->consultationRequests()
                ->with(['user', 'messages'])
                ->latest()
                ->paginate(15) ?? ConsultationRequest::query()->whereRaw('1 = 0')->paginate(15),
        ]);
    }

    public function reviews(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        $profile = $request->user()->lawyerProfile;

        return view('account.lawyer-reviews', [
            'reviews' => $profile?->reviews()->with('user')->latest()->paginate(12)
                ?? LawyerReview::query()->whereRaw('1 = 0')->paginate(12),
            'reviewCount' => $profile?->reviews()->count() ?? 0,
            'averageRating' => $profile?->reviews()->avg('rating'),
        ]);
    }

    public function clientMessages(Request $request): View
    {
        abort_unless($request->user()->role === 'client', 403);

        return view('account.client-messages', [
            'conversations' => $request->user()->consultationRequests()
                ->with(['lawyer', 'messages' => fn ($query) => $query->latest()->limit(1)])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function conversation(Request $request, ConsultationRequest $consultationRequest): View
    {
        $this->authorizeConversation($request, $consultationRequest);

        return view('account.conversation', [
            'consultationRequest' => $consultationRequest->load(['lawyer', 'user']),
            'messages' => $consultationRequest->messages()->with('sender')->oldest()->get(),
        ]);
    }

    public function sendMessage(Request $request, ConsultationRequest $consultationRequest): RedirectResponse
    {
        $this->authorizeConversation($request, $consultationRequest);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        ConversationMessage::create([
            'consultation_request_id' => $consultationRequest->id,
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('consultations.messages', $consultationRequest)
            ->with('status', __('app.ui.message_sent'));
    }

    public function storeReview(Request $request, ConsultationRequest $consultationRequest): RedirectResponse
    {
        abort_unless($request->user()->role === 'client', 403);
        abort_unless($consultationRequest->user_id === $request->user()->id, 404);
        abort_unless($consultationRequest->status === 'completed', 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($consultationRequest->review()->exists()) {
            abort(409, __('app.ui.review_already_submitted'));
        }

        LawyerReview::create([
            'consultation_request_id' => $consultationRequest->id,
            'lawyer_id' => $consultationRequest->lawyer_id,
            'user_id' => $request->user()->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return redirect()->route('lawyers.show', $consultationRequest->lawyer)
            ->with('status', __('app.ui.review_saved'));
    }

    private function authorizeConversation(Request $request, ConsultationRequest $consultationRequest): void
    {
        $user = $request->user();
        $isClient = $user->role === 'client' && $consultationRequest->user_id === $user->id;
        $isLawyer = $user->role === 'lawyer'
            && $user->lawyerProfile?->id === $consultationRequest->lawyer_id;

        abort_unless($isClient || $isLawyer, 403);
    }

    public function settings(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        return view('account.lawyer-settings');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['new_password'])) {
            $user->password = $data['new_password'];
        }

        $user->save();

        return redirect()->route('lawyer.settings')->with('status', __('app.ui.settings_saved'));
    }

    public function updateConsultationStatus(Request $request, ConsultationRequest $consultationRequest): RedirectResponse
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        $profile = $request->user()->lawyerProfile;
        abort_unless($profile && $consultationRequest->lawyer_id === $profile->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'declined', 'completed'])],
        ]);

        if (
            $data['status'] === 'accepted'
            && $consultationRequest->appointment_at
        ) {
            if ($consultationRequest->appointment_at->isPast()) {
                throw ValidationException::withMessages([
                    'status' => __('app.ui.appointment_time_passed'),
                ]);
            }

            if (
                $profile->consultationRequests()
                    ->where('id', '!=', $consultationRequest->id)
                    ->where('appointment_at', $consultationRequest->appointment_at)
                    ->where('status', 'accepted')
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => __('app.ui.slot_unavailable'),
                ]);
            }
        }

        $consultationRequest->update(['status' => $data['status']]);

        return back()->with('status', __('app.ui.request_status_saved'));
    }

    public function editProfile(Request $request): View
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        return view('account.profile-form', [
            'profile' => $request->user()->lawyerProfile?->load('documents'),
            'categories' => DirectoryController::categories(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'specialization' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'languages' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:300'],
            'biography' => ['required', 'string', 'min:40', 'max:10000'],
            'specialization_description' => ['nullable', 'string', 'max:1200'],
            'services' => ['nullable', 'string', 'max:5000'],
            'qualifications' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'string', 'max:200'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'consultation_fee' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'photo_url' => ['nullable', 'url', 'max:2048'],
            'credential' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $profile = $request->user()->lawyerProfile;
        $attributes = [
            ...$data,
            'languages' => array_values(array_filter(array_map('trim', explode(',', $data['languages'])))),
            'email' => $data['public_email'] ?? null,
            'is_demo' => false,
            'verified_at' => null,
            'verification_status' => 'pending',
        ];
        unset($attributes['public_email']);

        if ($profile) {
            $profile->fill($attributes)->save();
        } else {
            $attributes['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(6));
            $profile = $request->user()->lawyerProfile()->create($attributes);
        }
        AdminNotification::notifyAdministrators(
            ['verifications'],
            'Lawyer verification requested',
            $profile->name.' submitted a profile for credential review.',
            $profile,
        );
        if ($request->hasFile('credential')) {
            $path = $request->file('credential')->store('lawyer-credentials', 'local');
            abort_unless(is_string($path), 500, 'Credential document could not be stored.');
            LawyerDocument::create([
                'lawyer_id' => $profile->id,
                'uploaded_by' => $request->user()->id,
                'file_path' => $path,
                'original_name' => basename($request->file('credential')->getClientOriginalName()),
            ]);
        }

        return redirect()->route('lawyer.dashboard')->with('status', __('app.ui.profile_saved_status'));
    }
}
