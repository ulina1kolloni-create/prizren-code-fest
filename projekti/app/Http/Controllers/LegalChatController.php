<?php

namespace App\Http\Controllers;

use App\Services\LegalChatAssistant;
use App\Services\LegalChatException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LegalChatController extends Controller
{
    public function message(Request $request, LegalChatAssistant $assistant): JsonResponse
    {
        $this->authorizeAudience($request);

        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $message = trim(strip_tags($data['message']));
        $locale = app()->getLocale();
        $history = $request->session()->get('legal_chat_history', []);

        try {
            $classification = $assistant->classify($message, $history, $locale);
        } catch (LegalChatException $exception) {
            report($exception);

            $messageKey = config('chatbot.provider') === 'ollama'
                ? 'app.chat.ollama_unavailable'
                : 'app.chat.ai_unavailable';

            return response()->json(['message' => __($messageKey)], 503);
        }

        $reply = $this->buildReply($classification, $locale);
        $history[] = ['role' => 'user', 'content' => $message];
        $history[] = ['role' => 'assistant', 'content' => $reply];
        $request->session()->put('legal_chat_history', array_slice($history, -12));

        return response()->json([
            'reply' => $reply,
            'classification' => $classification,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $this->authorizeAudience($request);

        $request->session()->forget('legal_chat_history');

        return response()->json(['ok' => true]);
    }

    private function authorizeAudience(Request $request): void
    {
        abort_unless($request->user() === null || $request->user()->role === 'client', 403);
    }

    private function buildReply(array $classification, string $locale): string
    {
        $sq = $locale === 'sq';
        if ($classification['urgent_assistance']) {
            return $sq
                ? 'Situata mund të përfshijë rrezik urgjent. Nëse ka rrezik të menjëhershëm ose kërcënime serioze, kontaktoni shërbimet emergjente ose një avokat sa më shpejt. '.($classification['follow_up_question'] ?: '')
                : 'This situation may involve urgent danger. If there is immediate risk or serious threat, contact emergency services or seek legal assistance promptly. '.($classification['follow_up_question'] ?: '');
        }

        if ($classification['follow_up_needed']) {
            return $classification['follow_up_question']
                ?: ($sq
                    ? 'Më tregoni pak më shumë rreth situatës suaj dhe vendndodhjes ligjore që zbaton.'
                    : 'Tell me a little more about the situation and which jurisdiction applies.');
        }

        if ($classification['primary_specialization'] === null) {
            return $sq
                ? 'Unë nuk jam ende i sigurt se cilën fushë ligjore zgjidh situata juaj.'
                : 'I am not yet sure which area of law fits your situation.';
        }

        $name = $classification['primary_specialization'];
        $reason = $classification['reason'];
        $disclaimer = $sq
            ? 'Ky është një rekomandim preliminar, jo këshillë ligjore apo vendim juridik.'
            : 'This is a preliminary recommendation, not legal advice or a legal determination.';

        return ($sq
            ? 'Bazohem në situatën që përshkruat, rekomandimi kryesor është '
            : 'Based on what you described, the primary recommendation is ')
            .$name.'. '.$reason.' '.$disclaimer;
    }
}
