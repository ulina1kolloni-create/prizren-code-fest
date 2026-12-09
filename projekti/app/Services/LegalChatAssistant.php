<?php

namespace App\Services;

use App\Models\Lawyer;
use App\Models\Specialization;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LegalChatAssistant
{
    public function classify(string $message, array $history, string $locale): array
    {
        $specializations = Specialization::query()->orderBy('name')->get();
        $categories = $specializations->map(fn (Specialization $item) => [
            'id' => $item->id,
            'name' => $item->name,
            'description' => $item->description,
        ])->values()->all();

        $provider = (string) config('chatbot.provider', 'openai');
        $apiKey = (string) config('chatbot.openai_key');
        $messages = $this->messages($categories, $history, $message, $locale);
        $response = match ($provider) {
            'ollama' => $this->requestOllama($messages),
            'openai' => $apiKey !== '' ? $this->requestOpenAi($messages, $apiKey) : null,
            default => throw new LegalChatException('Unsupported legal chat provider.'),
        };

        $classification = $response !== null
            ? $this->validateClassification($response, $categories)
            : $this->fallbackClassification($message, $categories, $locale);

        $classification['lawyers'] = $this->matchingLawyers(
            $classification['primary_specialization'],
            $classification['secondary_specializations'],
        );

        return $classification;
    }

    private function messages(array $categories, array $history, string $message, string $locale): array
    {
        $catalog = collect($categories)->map(fn (array $item) => '- '.$item['name'].': '.($item['description'] ?: 'No additional description.')
        )->implode("\n");

        $system = 'You are a preliminary legal-intake assistant for a Kosovo-focused lawyer directory. '.
            "Converse in {$locale}, primarily Albanian for sq and English for en. ".
        'Only classify into the exact database categories below. Never invent categories or legal advice, state that a law has been violated, or predict a legal outcome. '.
        'Summarize allegations neutrally as the user described them. '.
            'Ask at most one short follow-up question when essential. Do not request unnecessary sensitive details. '.
            'For immediate danger, arrest, serious threats, or urgent deadlines, recommend urgent professional assistance and do not imply legal outcomes. '.
            'Choose the closest exact category whenever the described issue matches one; missing legal details or jurisdiction alone are not reasons to return null. '.
            'For example, eviction, rent, landlord, or tenant issues match Property and Real Estate Law; dismissal, wages, or workplace issues match Employment and Labor Law; divorce or custody issues match Family and Divorce Law. '.
            'Ask about jurisdiction separately when needed instead of leaving a clear specialization unclassified. '.
            "Return valid JSON only with keys: primary_specialization, secondary_specializations, confidence, reason, summary, follow_up_needed, follow_up_question, urgent_assistance.\n".
            'Use null primary_specialization and an empty secondary list when insufficient information. '.
            "Confidence must be high, medium, or low. urgent_assistance must be true or false.\n".
            "Allowed categories:\n".$catalog;

        $messages = [['role' => 'system', 'content' => $system]];
        foreach (array_slice($history, -10) as $turn) {
            if (isset($turn['role'], $turn['content']) && in_array($turn['role'], ['user', 'assistant'], true)) {
                $messages[] = ['role' => $turn['role'], 'content' => (string) $turn['content']];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        return $messages;
    }

    private function requestOllama(array $messages): array
    {
        try {
            $content = app(OllamaChatClient::class)->complete($messages, true, 0.2, 512);
        } catch (OllamaChatException $exception) {
            throw new LegalChatException('The local legal chat AI request failed.', $exception);
        }

        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            throw new LegalChatException('The local legal chat AI returned an invalid response.');
        }

        return $decoded;
    }

    private function requestOpenAi(array $messages, string $apiKey): array
    {
        try {
            $http = Http::acceptJson()
                ->withToken($apiKey)
                ->timeout((int) config('chatbot.openai_timeout', 30))
                ->post(config('chatbot.openai_url'), [
                    'model' => config('chatbot.openai_model'),
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => $messages,
                ]);
        } catch (ConnectionException $exception) {
            throw new LegalChatException('The configured legal chat AI could not be reached.', $exception);
        }

        if (! $http->successful()) {
            throw new LegalChatException('The configured legal chat AI returned an unsuccessful response.');
        }

        $content = $http->json('choices.0.message.content');
        $decoded = is_string($content) ? json_decode($content, true) : null;
        if (! is_array($decoded)) {
            throw new LegalChatException('The configured legal chat AI returned an invalid response.');
        }

        return $decoded;
    }

    private function validateClassification(array $response, array $categories): array
    {
        $names = array_column($categories, 'name');
        $primary = $this->matchName($response['primary_specialization'] ?? null, $names);
        $secondary = [];
        foreach ((array) ($response['secondary_specializations'] ?? []) as $name) {
            $matched = $this->matchName($name, $names);
            if ($matched !== null && $matched !== $primary && ! in_array($matched, $secondary, true)) {
                $secondary[] = $matched;
            }
        }

        $confidence = strtolower((string) ($response['confidence'] ?? 'low'));
        if (! in_array($confidence, ['high', 'medium', 'low'], true)) {
            $confidence = 'low';
        }
        if ($primary === null) {
            $confidence = 'low';
        }

        $followUpNeeded = (bool) ($response['follow_up_needed'] ?? false);

        return [
            'primary_specialization' => $primary,
            'secondary_specializations' => array_slice($secondary, 0, 3),
            'confidence' => $confidence,
            'reason' => $this->limitedText($response['reason'] ?? null, 500),
            'summary' => $this->limitedText($response['summary'] ?? null, 500),
            'follow_up_needed' => $followUpNeeded || $primary === null,
            'follow_up_question' => $this->limitedText($response['follow_up_question'] ?? null, 500),
            'urgent_assistance' => (bool) ($response['urgent_assistance'] ?? false),
        ];
    }

    private function fallbackClassification(string $message, array $categories, string $locale): array
    {
        $text = mb_strtolower($message);
        $urgent = preg_match('/(immediate danger|danger|threat|suicide|weapon|arrested|arrest|deadline|urgjent|rrezik|kërc[eë]nim|arm[eë]|ndaluar|afati urgjent)/iu', $text) === 1;

        $keywords = [
            'Criminal Law' => ['arrest', 'police', 'charged', 'crime', 'criminal', 'policia', 'arrestuar', 'paditje penale', 'krim'],
            'Family and Divorce Law' => ['divorce', 'custody', 'child', 'family', 'marriage', 'shkuror', 'kujdestari', 'familj', 'martes'],
            'Property and Real Estate Law' => ['landlord', 'tenant', 'eviction', 'rent', 'property', 'house', 'lease', 'qira', 'pron', 'qiramarr', 'banes'],
            'Business and Corporate Law' => ['business', 'company', 'corporation', 'partner', 'startup', 'biznes', 'kompani', 'korporat'],
            'Employment and Labor Law' => ['employer', 'employee', 'fired', 'termination', 'harassment', 'workplace', 'wage', 'punës', 'pusho', 'shefi', 'pag', 'punëdh'],
            'Immigration Law' => ['visa', 'residence', 'citizenship', 'immigration', 'deport', 'viza', 'banim', 'shtetës'],
            'Personal Injury Law' => ['accident', 'injury', 'medical negligence', 'damages', 'aksident', 'lëndim', 'dëm'],
            'Civil Disputes' => ['debt', 'dispute', 'neighbor', 'conflict', 'mosmarr', 'borxh', 'mosmarrveshje', 'fqin'],
            'Inheritance and Estate Law' => ['inheritance', 'estate', 'will', 'probate', 'trashigim', 'pasuri', 'trashëgim', 'testament'],
            'Contract Law' => ['contract', 'agreement', 'terms', 'supplier', 'kontrat', 'marrvesh'],
            'Administrative Law' => ['government', 'administrative', 'permit', 'licence', 'appeal', 'qeveri', 'administrativ', 'leje', 'apelim'],
        ];

        $scores = [];
        foreach ($keywords as $name => $terms) {
            $score = 0;
            foreach ($terms as $term) {
                if (str_contains($text, mb_strtolower($term))) {
                    $score++;
                }
            }
            $scores[$name] = $score;
        }
        arsort($scores);
        $ranked = array_filter($scores, fn (int $score) => $score > 0);
        $primaryName = array_key_first($ranked) ?: null;

        $names = array_column($categories, 'name');
        $primaryName = $this->matchName($primaryName, $names);
        $secondary = array_slice(array_keys(array_filter($ranked, fn (int $score) => $score > 0)), 1, 3);
        $secondary = array_values(array_filter(array_map(fn ($name) => $this->matchName($name, $names), $secondary)));

        $sufficient = $primaryName !== null && (count($ranked) > 0);
        $followUpNeeded = ! $sufficient;

        $sq = $locale === 'sq';

        return [
            'primary_specialization' => $primaryName,
            'secondary_specializations' => $secondary,
            'confidence' => $primaryName !== null ? (reset($ranked) >= 2 ? 'high' : 'medium') : 'low',
            'reason' => $primaryName
                ? ($sq ? 'Situata përputhet kryesisht me këtë fushë ligjore.' : 'This situation appears to relate primarily to this area of law.')
                : ($sq ? 'Na tregoni pak më shumë për çfarë lidhet problemi.' : 'Please tell us a little more about what the problem relates to.'),
            'summary' => $sq ? 'Përmbledhje e situatës tuaj bazuar në informacionin e dhënë.' : 'Summary based on the information you provided.',
            'follow_up_needed' => $followUpNeeded,
            'follow_up_question' => $followUpNeeded
                ? ($sq ? 'Cila është çështja kryesore: puna, prona, familja, kontrata, imigracioni, pasuria, një aksident apo një çështje penale?' : 'Is the main issue work, property, family, a contract, immigration, inheritance, an accident, or a criminal matter?')
                : null,
            'urgent_assistance' => $urgent,
        ];
    }

    private function matchingLawyers(?string $primaryName, array $secondaryNames): array
    {
        $names = array_filter(array_merge([$primaryName], $secondaryNames));
        if ($names === []) {
            return [];
        }

        return Lawyer::query()
            ->publiclyVisible()
            ->whereIn('specialization', $names)
            ->orderByRaw('CASE WHEN specialization = ? THEN 0 ELSE 1 END', [(string) $primaryName])
            ->orderByDesc('is_featured')
            ->orderByDesc('years_experience')
            ->take(6)
            ->get()
            ->map(fn (Lawyer $lawyer) => [
                'id' => $lawyer->id,
                'name' => $lawyer->name,
                'slug' => $lawyer->slug,
                'photo_url' => $lawyer->photo_url,
                'specialization' => $lawyer->specialization,
                'experience' => $lawyer->years_experience,
                'location' => $lawyer->city,
                'profile_url' => route('lawyers.show', $lawyer),
            ])
            ->all();
    }

    private function matchName(mixed $value, array $names): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        foreach ($names as $name) {
            if (strcasecmp(trim($value), trim($name)) === 0 || Str::slug($value) === Str::slug($name)) {
                return $name;
            }
        }

        return null;
    }

    private function limitedText(mixed $value, int $limit): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Str::limit(trim(strip_tags($value)), $limit, '');
    }
}
