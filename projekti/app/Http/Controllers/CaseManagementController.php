<?php

namespace App\Http\Controllers;

use App\Models\CaseAssistantAuditLog;
use App\Models\CaseAssistantSummary;
use App\Models\CaseAssistantTask;
use App\Models\ConsultationRequest;
use App\Models\Specialization;
use App\Services\CaseAssistantException;
use App\Services\CaseAssistantService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CaseManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeLawyer($request);
        $profile = $request->user()->lawyerProfile;
        $cases = $profile
            ? $profile->consultationRequests()
                ->with(['user' => fn ($query) => $query->withTrashed()])
                ->withCount('messages')
                ->latest()
                ->paginate(12)
            : ConsultationRequest::query()->whereRaw('1 = 0')->paginate(12);

        return view('account.case-assistant-index', compact('cases'));
    }

    public function show(Request $request, ConsultationRequest $consultationRequest): View
    {
        $this->authorizeCase($request, $consultationRequest);

        $consultationRequest->load([
            'user' => fn ($query) => $query->withTrashed(),
            'caseAssistantSummary' => fn ($query) => $query->where('lawyer_id', $request->user()->id),
            'caseAssistantTasks' => fn ($query) => $query->where('lawyer_id', $request->user()->id)
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->latest(),
        ]);

        $timeline = collect([[
            'at' => $consultationRequest->created_at,
            'title' => __('app.case_assistant.client_request'),
            'actor' => $consultationRequest->user->name,
            'body' => $consultationRequest->message,
        ]]);
        $messages = $consultationRequest->messages()
            ->with(['sender' => fn ($query) => $query->withTrashed()])
            ->latest('created_at')
            ->take(100)
            ->get()
            ->reverse()
            ->values();

        foreach ($messages as $message) {
            $timeline->push([
                'at' => $message->created_at,
                'title' => __('app.case_assistant.recorded_message'),
                'actor' => $message->sender?->name ?? __('app.case_assistant.removed_account'),
                'body' => $message->body,
            ]);
        }

        if ($consultationRequest->appointment_at) {
            $timeline->push([
                'at' => $consultationRequest->appointment_at,
                'title' => __('app.case_assistant.consultation_time'),
                'actor' => null,
                'body' => null,
            ]);
        }

        $timeline = $timeline->sortBy(fn (array $entry) => $entry['at'])->values();
        $pendingTasks = $request->session()->get($this->sessionKey($request, $consultationRequest, 'tasks'), []);
        $specialtyLabels = Specialization::query()->orderBy('name')->pluck('name')
            ->mapWithKeys(fn (string $name) => [
                $name => __('app.specialties.'.Str::slug($name)),
            ])->all();

        return view('account.case-assistant-show', [
            'case' => $consultationRequest,
            'timeline' => $timeline,
            'messages' => $messages,
            'savedSummary' => $consultationRequest->caseAssistantSummary,
            'tasks' => $consultationRequest->caseAssistantTasks,
            'pendingTasks' => $pendingTasks,
            'specialtyLabels' => $specialtyLabels,
            'assistantCopy' => [
                'reference' => __('app.case_assistant.reference'),
                'summaryLabel' => __('app.case_assistant.summary_label'),
                'mainIssue' => __('app.case_assistant.main_issue'),
                'parties' => __('app.case_assistant.parties'),
                'importantDates' => __('app.case_assistant.important_dates'),
                'potentialIssues' => __('app.case_assistant.potential_issues'),
                'missingInformation' => __('app.case_assistant.missing_information'),
                'importantDocuments' => __('app.case_assistant.important_documents'),
                'suggestedNextSteps' => __('app.case_assistant.suggested_next_steps'),
                'aiTimeline' => __('app.case_assistant.ai_timeline'),
                'specializations' => __('app.case_assistant.possible_specializations'),
                'suggestedDueDate' => __('app.case_assistant.suggested_due_date'),
                'notIdentified' => __('app.case_assistant.not_identified'),
                'noDocuments' => __('app.case_assistant.no_documents'),
                'confidenceLabel' => __('app.case_assistant.ai_confidence'),
                'confidence' => [
                    'high' => __('app.case_assistant.confidence_high'),
                    'medium' => __('app.case_assistant.confidence_medium'),
                    'low' => __('app.case_assistant.confidence_low'),
                ],
                'deadlineStates' => [
                    'upcoming' => __('app.case_assistant.deadline_upcoming'),
                    'past' => __('app.case_assistant.deadline_past'),
                    'unconfirmed' => __('app.case_assistant.deadline_unconfirmed'),
                ],
                'summaryDisclaimer' => __('app.case_assistant.summary_disclaimer'),
                'specialtyLabels' => $specialtyLabels,
            ],
        ]);
    }

    public function generateSummary(
        Request $request,
        ConsultationRequest $consultationRequest,
        CaseAssistantService $assistant,
    ): JsonResponse {
        $this->authorizeCase($request, $consultationRequest);
        $request->validate(['consent' => ['accepted']]);
        $key = $this->sessionKey($request, $consultationRequest, 'summary');
        $request->session()->forget([$key, $this->sessionKey($request, $consultationRequest, 'tasks')]);
        $this->extendAiExecutionTime();

        try {
            $summary = $assistant->summarize(
                $consultationRequest,
                $request->user()->lawyerProfile,
            );
        } catch (CaseAssistantException $exception) {
            Log::warning('Lawyer case summary generation failed.', [
                'case_id' => $consultationRequest->id,
                'exception' => $exception::class,
            ]);

            return response()->json(['message' => __('app.case_assistant.ai_error')], 503);
        }

        $request->session()->put($key, $summary);
        $request->session()->put($this->sessionKey($request, $consultationRequest, 'tasks'), $summary['suggested_tasks']);
        $this->audit($request, $consultationRequest, 'summary_generated');

        return response()->json(['summary' => $summary]);
    }

    public function saveSummary(Request $request, ConsultationRequest $consultationRequest): JsonResponse
    {
        $this->authorizeCase($request, $consultationRequest);
        $key = $this->sessionKey($request, $consultationRequest, 'summary');
        $summaryData = $request->session()->get($key);
        abort_unless(is_array($summaryData), 409, __('app.case_assistant.summary_expired'));

        $summary = DB::transaction(function () use ($request, $consultationRequest, $summaryData) {
            $summary = CaseAssistantSummary::query()->updateOrCreate(
                ['consultation_request_id' => $consultationRequest->id],
                [
                    'lawyer_id' => $request->user()->id,
                    'summary' => $summaryData,
                    'approved_at' => now(),
                ],
            );

            $this->audit($request, $consultationRequest, 'summary_approved', $summary);

            return $summary;
        });

        $request->session()->forget($key);

        return response()->json([
            'message' => __('app.case_assistant.summary_saved'),
            'approved_at' => $summary->approved_at->toIso8601String(),
        ]);
    }

    public function chat(
        Request $request,
        ConsultationRequest $consultationRequest,
        CaseAssistantService $assistant,
    ): JsonResponse {
        $this->authorizeCase($request, $consultationRequest);
        $data = $request->validate([
            'consent' => ['accepted'],
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:2000'],
        ]);
        $this->extendAiExecutionTime();

        try {
            $answer = $assistant->answer(
                $consultationRequest,
                $request->user()->lawyerProfile,
                trim($data['message']),
                $data['history'] ?? [],
            );
        } catch (CaseAssistantException $exception) {
            Log::warning('Lawyer case chat request failed.', [
                'case_id' => $consultationRequest->id,
                'exception' => $exception::class,
            ]);

            return response()->json(['message' => __('app.case_assistant.ai_error')], 503);
        }

        $this->audit($request, $consultationRequest, 'case_question_asked');

        return response()->json(['reply' => $answer]);
    }

    private function extendAiExecutionTime(): void
    {
        $aiTimeout = config('chatbot.provider') === 'ollama'
            ? (int) config('chatbot.case_assistant_ollama_timeout', 120)
            : 60;
        $currentLimit = (int) ini_get('max_execution_time');

        set_time_limit(max($currentLimit, $aiTimeout + 15));
    }

    public function approveTasks(Request $request, ConsultationRequest $consultationRequest): JsonResponse
    {
        $this->authorizeCase($request, $consultationRequest);
        $data = $request->validate([
            'task_ids' => ['required', 'array', 'min:1', 'max:8'],
            'task_ids.*' => ['required', 'string', 'uuid', 'distinct'],
        ]);

        $key = $this->sessionKey($request, $consultationRequest, 'tasks');
        $suggestions = collect($request->session()->get($key, []))->keyBy('id');
        abort_if($suggestions->isEmpty(), 409, __('app.case_assistant.tasks_expired'));

        $approved = collect($data['task_ids'])->map(function (string $id) use ($suggestions) {
            return $suggestions->get($id);
        });
        abort_if($approved->contains(null), 422, __('app.case_assistant.tasks_expired'));

        $tasks = DB::transaction(function () use ($request, $consultationRequest, $approved) {
            $tasks = $approved->map(function (array $suggestion) use ($request, $consultationRequest) {
                $dueDate = $suggestion['due_date'] ?? null;
                if ($dueDate !== null) {
                    $parsed = Carbon::createFromFormat('!Y-m-d', $dueDate);
                    $dueDate = $parsed && $parsed->format('Y-m-d') === $dueDate ? $dueDate : null;
                }

                return CaseAssistantTask::query()->create([
                    'consultation_request_id' => $consultationRequest->id,
                    'lawyer_id' => $request->user()->id,
                    'title' => Str::limit((string) ($suggestion['title'] ?? ''), 180, ''),
                    'details' => $suggestion['reason'] ?? null,
                    'due_date' => $dueDate,
                    'status' => 'pending',
                    'approved_at' => now(),
                ]);
            });

            $this->audit($request, $consultationRequest, 'tasks_approved', null, [
                'task_count' => $tasks->count(),
                'task_ids' => $tasks->pluck('id')->all(),
            ]);

            return $tasks;
        });

        $request->session()->forget($key);

        return response()->json([
            'message' => __('app.case_assistant.tasks_approved'),
            'tasks' => $tasks->map(fn (CaseAssistantTask $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'details' => $task->details,
                'due_date' => $task->due_date?->toDateString(),
                'status' => $task->status,
            ])->values(),
        ]);
    }

    public function completeTask(
        Request $request,
        ConsultationRequest $consultationRequest,
        CaseAssistantTask $task,
    ) {
        $this->authorizeCase($request, $consultationRequest);
        abort_unless(
            $task->consultation_request_id === $consultationRequest->id
                && $task->lawyer_id === $request->user()->id,
            404,
        );

        if ($task->status !== 'completed') {
            DB::transaction(function () use ($request, $consultationRequest, $task) {
                $task->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
                $this->audit($request, $consultationRequest, 'task_completed', $task, [
                    'status' => 'completed',
                ]);
            });
        }

        return back()->with('status', __('app.case_assistant.task_completed'));
    }

    private function authorizeLawyer(Request $request): void
    {
        abort_unless($request->user()?->role === 'lawyer', 403);
    }

    private function authorizeCase(Request $request, ConsultationRequest $case): void
    {
        $this->authorizeLawyer($request);
        $lawyer = $request->user()->lawyerProfile;
        abort_unless($lawyer && $case->lawyer_id === $lawyer->id, 404);
    }

    private function sessionKey(Request $request, ConsultationRequest $case, string $key): string
    {
        return 'case_assistant.'.$request->user()->id.'.'.$case->id.'.'.$key;
    }

    private function audit(
        Request $request,
        ConsultationRequest $case,
        string $action,
        ?object $subject = null,
        array $metadata = [],
    ): void {
        CaseAssistantAuditLog::query()->create([
            'lawyer_id' => $request->user()->id,
            'consultation_request_id' => $case->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata === [] ? null : $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
        ]);
    }
}
