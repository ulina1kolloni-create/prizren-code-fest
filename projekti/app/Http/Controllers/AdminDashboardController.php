<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\AdminNotification;
use App\Models\ConsultationRequest;
use App\Models\Lawyer;
use App\Models\Specialization;
use App\Models\User;
use App\Services\PlatformInsightsDateRange;
use App\Services\PlatformInsightsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(Request $request, PlatformInsightsService $insights, PlatformInsightsDateRange $dateRange): View
    {
        $this->authorizeSection($request, 'dashboard');
        [$from, $to] = $dateRange->fromRequest($request);
        $now = now();
        $analytics = $insights->dashboard($from, $to, app()->getLocale());

        $appointmentCounts = ConsultationRequest::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $registrationMonths = collect($analytics['monthly']);

        $specializationCounts = collect($analytics['specializations'])
            ->sortByDesc('lawyers')
            ->take(8)
            ->map(fn (array $item) => (object) ['specialization' => $item['name'], 'total' => $item['lawyers']])
            ->values();

        $recentActivity = $this->recentActivity();

        return view('admin.dashboard', [
            'stats' => [
                'lawyers' => Lawyer::query()->where('is_demo', false)->count(),
                'clients' => User::query()->where('role', 'client')->count(),
                'active_lawyers' => Lawyer::query()->where('is_demo', false)->where('account_status', 'active')->where('verification_status', 'approved')->count(),
                'pending_lawyers' => Lawyer::query()->where('is_demo', false)->whereIn('verification_status', ['pending', 'documents_requested'])->count(),
                'rejected_lawyers' => Lawyer::query()->where('is_demo', false)->where('verification_status', 'rejected')->count(),
                'suspended_accounts' => User::query()->where('is_active', false)->count()
                    + Lawyer::query()->where('is_demo', false)
                        ->where('account_status', 'suspended')
                        ->where(function (Builder $query) {
                            $query->whereNull('user_id')
                                ->orWhereDoesntHave('user')
                                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true));
                        })->count(),
                'appointments' => $appointmentCounts->sum(),
                'pending_appointments' => $appointmentCounts->get('pending', 0),
                'completed_appointments' => $appointmentCounts->get('completed', 0),
                'cancelled_appointments' => $appointmentCounts->get('cancelled', 0) + $appointmentCounts->get('declined', 0),
                'users' => User::query()->count(),
                'new_week' => User::query()->where('created_at', '>=', $now->copy()->startOfWeek())->count(),
                'new_month' => User::query()->whereBetween('created_at', [$now->copy()->startOfMonth(), $now])->count(),
            ],
            'registrationMonths' => $registrationMonths,
            'specializationCounts' => $specializationCounts,
            'recentActivity' => $recentActivity,
            'analytics' => $analytics,
        ]);
    }

    public function lawyers(Request $request): View
    {
        $this->authorizeSection($request, 'lawyers');
        $filters = $request->validate([
            'id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
            'specialization' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'verification' => ['nullable', 'in:pending,approved,rejected,documents_requested'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);

        $lawyers = Lawyer::query()
            ->where('is_demo', false)
            ->when(isset($filters['id']), fn (Builder $query) => $query->whereKey($filters['id']))
            ->with([
                'user',
                'consultationRequests' => fn (HasMany $query) => $query->with('user')->latest()->limit(5),
            ])
            ->withCount('consultationRequests')
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(function (Builder $query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('email', 'like', "%{$q}%"));
            }))
            ->when($filters['specialization'] ?? null, fn (Builder $query, string $value) => $query->where('specialization', $value))
            ->when($filters['city'] ?? null, fn (Builder $query, string $value) => $query->where('city', 'like', "%{$value}%"))
            ->when(isset($filters['experience']), fn (Builder $query) => $query->where('years_experience', '>=', $filters['experience']))
            ->when($filters['verification'] ?? null, fn (Builder $query, string $value) => $query->where('verification_status', $value))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('account_status', $value))
            ->orderBy('created_at', ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.records', [
            'section' => 'lawyers',
            'records' => $lawyers,
            'filters' => $filters,
            'specializations' => Specialization::query()->orderBy('name')->get(),
        ]);
    }

    public function clients(Request $request): View
    {
        $this->authorizeSection($request, 'clients');
        $filters = $request->validate([
            'id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,inactive'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);

        $clients = User::query()->where('role', 'client')
            ->when(isset($filters['id']), fn (Builder $query) => $query->whereKey($filters['id']))
            ->with(['consultationRequests' => fn (HasMany $query) => $query->with('lawyer')->latest()->limit(10)])
            ->withCount('consultationRequests')
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(function (Builder $query) use ($q) {
                $query->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            }))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderBy('created_at', ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.records', ['section' => 'clients', 'records' => $clients, 'filters' => $filters]);
    }

    public function appointments(Request $request): View
    {
        $this->authorizeSection($request, 'appointments');
        $filters = $request->validate([
            'id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:pending,accepted,completed,declined,cancelled'],
            'date' => ['nullable', 'date'],
            'lawyer' => ['nullable', 'string', 'max:120'],
            'client' => ['nullable', 'string', 'max:120'],
        ]);

        $appointments = ConsultationRequest::query()
            ->with(['user', 'lawyer'])
            ->when(isset($filters['id']), fn (Builder $query) => $query->whereKey($filters['id']))
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(function (Builder $query) use ($q) {
                $query->whereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                    ->orWhereHas('lawyer', fn (Builder $lawyerQuery) => $lawyerQuery->where('name', 'like', "%{$q}%"));
            }))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('appointment_at', $date))
            ->when($filters['lawyer'] ?? null, fn (Builder $query, string $name) => $query->whereHas('lawyer', fn (Builder $lawyerQuery) => $lawyerQuery->where('name', 'like', "%{$name}%")))
            ->when($filters['client'] ?? null, fn (Builder $query, string $name) => $query->whereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$name}%")->orWhere('email', 'like', "%{$name}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.records', ['section' => 'appointments', 'records' => $appointments, 'filters' => $filters]);
    }

    public function verifications(Request $request): View
    {
        $this->authorizeSection($request, 'verifications');
        $filters = $request->validate([
            'id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:pending,approved,rejected,documents_requested'],
        ]);
        $status = $filters['status'] ?? null;

        $lawyers = Lawyer::query()->with(['user', 'documents'])
            ->where('is_demo', false)
            ->when(isset($filters['id']), fn (Builder $query) => $query->whereKey($filters['id']))
            ->when($status, fn (Builder $query, string $value) => $query->where('verification_status', $value))
            ->when(! $status, fn (Builder $query) => $query->whereIn('verification_status', ['pending', 'documents_requested']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.records', [
            'section' => 'verifications',
            'records' => $lawyers,
            'filters' => $filters,
        ]);
    }

    public function specializations(Request $request): View
    {
        $this->authorizeSection($request, 'specializations');
        $filters = $request->validate(['id' => ['nullable', 'integer', 'min:1']]);
        $specializations = Specialization::query()
            ->when(isset($filters['id']), fn (Builder $query) => $query->whereKey($filters['id']))
            ->orderBy('name')
            ->paginate(20);

        $specializations->getCollection()->transform(function (Specialization $specialization) {
            $specialization->lawyers_count = Lawyer::query()->where('is_demo', false)->where('specialization', $specialization->name)->count();

            return $specialization;
        });

        return view('admin.records', ['section' => 'specializations', 'records' => $specializations, 'filters' => $filters]);
    }

    public function administrators(Request $request): View
    {
        $this->authorizeSection($request, 'administrators');
        $administrators = User::query()
            ->whereIn('role', ['super_admin', 'admin', 'moderator'])
            ->latest()
            ->paginate(20);

        return view('admin.records', ['section' => 'administrators', 'records' => $administrators, 'filters' => []]);
    }

    public function activity(Request $request): View
    {
        $this->authorizeSection($request, 'reports');

        return view('admin.records', [
            'section' => 'activity',
            'records' => AdminAuditLog::query()->with('admin')->latest()->paginate(30),
            'filters' => [],
        ]);
    }

    public function notifications(Request $request): View
    {
        $this->authorizeNotifications($request);

        return view('admin.records', [
            'section' => 'notifications',
            'records' => $request->user()->adminNotifications()->latest()->paginate(25),
            'filters' => [],
        ]);
    }

    public function markNotificationRead(Request $request, AdminNotification $notification): RedirectResponse
    {
        $this->authorizeNotifications($request);
        $notification = $request->user()->adminNotifications()->whereKey($notification->id)->firstOrFail();
        $notification->update(['read_at' => now()]);

        return back()->with('status', __('admin.flash.notification_read'));
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $this->authorizeNotifications($request);
        $request->user()->adminNotifications()->unread()->update(['read_at' => now()]);

        return back()->with('status', __('admin.flash.notifications_read'));
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $this->authorizeSection($request, 'reports');
        abort_unless(in_array($type, ['lawyers', 'clients', 'appointments', 'verifications', 'registrations', 'suspensions'], true), 404);

        $filename = 'platform-'.$type.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($type): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            $headers = match ($type) {
                'lawyers', 'verifications' => [__('admin.labels.name'), __('admin.labels.email'), __('admin.labels.phone'), __('admin.labels.city'), __('admin.labels.specialization'), __('admin.labels.years_experience'), __('admin.labels.verification'), __('admin.labels.account_status'), __('admin.labels.registered')],
                'clients' => [__('admin.labels.name'), __('admin.labels.email'), __('admin.labels.phone'), __('admin.labels.city'), __('admin.labels.account_status'), __('admin.labels.registered')],
                'registrations' => [__('admin.labels.name'), __('admin.labels.email'), __('admin.labels.role'), __('admin.labels.account_status'), __('admin.labels.registered')],
                'suspensions' => [__('admin.labels.account'), __('admin.labels.name'), __('admin.labels.email'), __('admin.labels.city'), __('admin.labels.status'), __('admin.labels.updated_at')],
                default => [__('admin.labels.lawyer'), __('admin.labels.client'), __('admin.labels.appointment_time'), __('admin.labels.status'), __('admin.labels.requested')],
            };
            fputcsv($output, $headers);

            $rows = match ($type) {
                'lawyers', 'verifications' => Lawyer::query()->where('is_demo', false)->with('user')->orderBy('id')->lazyById(500)->map(fn (Lawyer $lawyer) => [
                    $lawyer->name, $lawyer->email ?: $lawyer->user?->email, $lawyer->phone, $lawyer->city, $lawyer->specialization,
                    $lawyer->years_experience, $lawyer->verification_status, $lawyer->account_status, $lawyer->created_at,
                ]),
                'clients' => User::query()->where('role', 'client')->orderBy('id')->lazyById(500)->map(fn (User $user) => [
                    $user->name, $user->email, $user->phone, $user->city, $user->is_active ? 'active' : 'inactive', $user->created_at,
                ]),
                'registrations' => User::query()->orderBy('id')->lazyById(500)->map(fn (User $user) => [
                    $user->name, $user->email, $user->role, $user->is_active ? 'active' : 'inactive', $user->created_at,
                ]),
                'suspensions' => User::query()->where('is_active', false)->orderBy('id')->lazyById(500)->map(fn (User $user) => [
                    ucfirst($user->role), $user->name, $user->email, $user->city, 'suspended', $user->updated_at,
                ])->concat(Lawyer::query()->where('is_demo', false)->where('account_status', 'suspended')
                    ->where(function (Builder $query) {
                        $query->whereNull('user_id')
                            ->orWhereDoesntHave('user')
                            ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true));
                    })->orderBy('id')->lazyById(500)->map(fn (Lawyer $lawyer) => [
                        'Lawyer', $lawyer->name, $lawyer->email, $lawyer->city, 'suspended', $lawyer->updated_at,
                    ])),
                default => ConsultationRequest::query()->with(['user', 'lawyer'])->orderBy('id')->lazyById(500)->map(fn (ConsultationRequest $appointment) => [
                    $appointment->lawyer?->name, $appointment->user?->name, $appointment->appointment_at, $appointment->status, $appointment->created_at,
                ]),
            };

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safeCsvCell(...), $row));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+\-@]/u', $cell) ? "'".$cell : $cell;
    }

    private function authorizeSection(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasAdminPermission($permission), 403);
    }

    private function authorizeNotifications(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['super_admin', 'admin', 'moderator'], true), 403);
    }

    private function recentActivity(): Collection
    {
        $audit = AdminAuditLog::query()->with('admin')->latest()->take(8)->get()->map(fn (AdminAuditLog $log) => [
            'title' => __('admin.activity_actions.'.str_replace('.', '_', $log->action)),
            'detail' => ($log->admin?->name ?? __('admin.labels.former_administrator')).' · '.class_basename($log->subject_type ?? 'Platform'),
            'created_at' => $log->created_at,
        ]);
        $registrations = User::query()->latest()->take(5)->get()->map(fn (User $user) => [
            'title' => match ($user->role) {
                'super_admin', 'admin', 'moderator' => __('admin.activity.registrations.administrator'),
                'lawyer' => __('admin.activity.registrations.lawyer'),
                default => __('admin.activity.registrations.client'),
            },
            'detail' => $user->name,
            'created_at' => $user->created_at,
        ]);
        $appointments = ConsultationRequest::query()->with(['user', 'lawyer'])->latest()->take(5)->get()->map(fn (ConsultationRequest $appointment) => [
            'title' => __('admin.activity.appointment', ['status' => __('admin.statuses.'.$appointment->status)]),
            'detail' => ($appointment->user?->name ?? __('admin.labels.client')).' · '.($appointment->lawyer?->name ?? __('admin.labels.lawyer')),
            'created_at' => $appointment->created_at,
        ]);

        return $audit->concat($registrations)->concat($appointments)->sortByDesc('created_at')->take(12)->values();
    }
}
