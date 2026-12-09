<?php

namespace App\Http\Controllers;

use App\Services\AdminAssistantException;
use App\Services\AdminAssistantService;
use App\Services\AdminManagementActionService;
use App\Services\PlatformInsightsException;
use App\Services\UnsupportedAnalyticsQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAssistantController extends Controller
{
    public function ask(Request $request, AdminAssistantService $assistant): JsonResponse
    {
        abort_unless($request->user()->hasAdminPermission('dashboard'), 403, __('admin.assistant.permission_denied'));
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $result = $assistant->ask(trim(strip_tags($data['question'])), $request->user(), app()->getLocale());
        } catch (UnsupportedAnalyticsQuestion $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (PlatformInsightsException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        return response()->json($result);
    }

    public function confirm(
        Request $request,
        AdminAssistantService $assistant,
        AdminManagementActionService $actions,
    ): JsonResponse {
        abort_unless($request->user()->hasAdminPermission('dashboard'), 403, __('admin.assistant.permission_denied'));
        $data = $request->validate(['token' => ['required', 'string', 'size:48']]);

        try {
            $result = $assistant->confirm($data['token'], $request->user(), $request, $actions);
        } catch (AdminAssistantException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->statusCode);
        }

        return response()->json($result);
    }

    public function discard(Request $request, AdminAssistantService $assistant): JsonResponse
    {
        abort_unless($request->user()->hasAdminPermission('dashboard'), 403, __('admin.assistant.permission_denied'));
        $data = $request->validate([
            'token' => ['nullable', 'string', 'size:48'],
            'all' => ['nullable', 'boolean'],
        ]);
        $assistant->discard($data['token'] ?? null, (bool) ($data['all'] ?? false), $request->user());

        return response()->json(['message' => __('admin.assistant.conversation_cleared')]);
    }
}
