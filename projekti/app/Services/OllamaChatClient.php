<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OllamaChatClient
{
    public function complete(
        array $messages,
        bool $json = false,
        float $temperature = 0.2,
        int $numPredict = 2048,
        ?int $timeout = null,
        ?array $jsonSchema = null,
    ): string {
        $payload = [
            'model' => config('chatbot.ollama_model'),
            'think' => false,
            'stream' => false,
            'options' => ['temperature' => $temperature, 'num_predict' => $numPredict],
            'messages' => $messages,
        ];
        if ($json) {
            $payload['format'] = $jsonSchema ?? 'json';
        }

        try {
            $response = Http::acceptJson()
                ->timeout(max(1, $timeout ?? (int) config('chatbot.ollama_timeout', 90)))
                ->post(config('chatbot.ollama_url'), $payload);
            $response->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new OllamaChatException('The local Ollama chat request failed.', $exception);
        }

        $content = $response->json('message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new OllamaChatException('The local Ollama chat returned an empty response.');
        }

        return trim($content);
    }
}
