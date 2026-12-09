<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Lawyer;
use App\Services\ProfileImprovementAssistant;
use App\Services\ProfileImprovementException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileImprovementController extends Controller
{
    public function analyze(Request $request, ProfileImprovementAssistant $assistant): JsonResponse
    {
        $request->validate(['consent' => ['required', 'accepted']]);
        $profile = $this->profile($request);
        $this->extendAiExecutionTime();

        try {
            return response()->json($assistant->analyze($profile, app()->getLocale()));
        } catch (ProfileImprovementException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }

    public function write(Request $request, ProfileImprovementAssistant $assistant): JsonResponse
    {
        $data = $request->validate([
            'consent' => ['required', 'accepted'],
            'field' => ['required', 'in:biography,specialization_description,services,summary'],
            'style' => ['required', 'in:formal,approachable,modern'],
            'draft' => ['nullable', 'string', 'max:10000'],
        ]);

        $this->extendAiExecutionTime();

        try {
            $text = $assistant->write(
                $this->profile($request),
                $data['field'],
                $data['style'],
                $data['draft'] ?? null,
                app()->getLocale(),
            );
        } catch (ProfileImprovementException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        return response()->json(['field' => $data['field'], 'text' => $text]);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'changes' => ['required', 'array:biography,specialization_description,services,summary', 'min:1'],
            'changes.biography' => ['sometimes', 'string', 'min:40', 'max:10000'],
            'changes.specialization_description' => ['sometimes', 'string', 'max:1200'],
            'changes.services' => ['sometimes', 'string', 'max:5000'],
            'changes.summary' => ['sometimes', 'string', 'max:300'],
        ]);
        $changes = $data['changes'];

        $profile = $this->profile($request);
        $profile->fill($changes);
        $profile->is_demo = false;
        $profile->verified_at = null;
        $profile->verification_status = 'pending';
        $profile->save();

        AdminNotification::notifyAdministrators(
            ['verifications'],
            'Lawyer profile updated',
            $profile->name.' approved AI-assisted profile changes and requested profile review.',
            $profile,
        );

        $message = __('app.profile_assistant.saved');
        $request->session()->flash('status', $message);

        return response()->json([
            'message' => $message,
            'profile' => $profile->only(array_keys($changes)),
        ]);
    }

    private function profile(Request $request): Lawyer
    {
        abort_unless($request->user()->role === 'lawyer', 403);

        return Lawyer::query()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function extendAiExecutionTime(): void
    {
        $aiTimeout = config('chatbot.provider') === 'ollama'
            ? (int) config('chatbot.profile_assistant_ollama_timeout', 120)
            : 60;

        set_time_limit(max((int) ini_get('max_execution_time'), $aiTimeout + 15));
    }
}
