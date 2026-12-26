<?php

namespace App\Http\Controllers;

use App\Llm\TriageSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TriageController extends Controller
{
    public function __invoke(Request $request)
    {
        $input = Validator::make($request->all(), ['text' => ['required', 'string', 'max:2000']]);

        if ($input->fails()) {
            return response()->json(['error' => $input->errors()->first(), 'field' => 'text'], 400);
        }

        if (!config('services.llm.enabled')) {
            return response()->json(['error' => 'Classification is turned off'], 503);
        }

        if (config('services.llm.stub')) {
            return response()->json(TriageSchema::stub());
        }

        set_time_limit(300);
        $text = json_encode(['text' => $request->input('text')]);

        try {
            // Ask, and ask one more time if the answer is bad
            $data = $this->ask($text) ?? $this->ask($text, true);
        } catch (ConnectionException) {
            Log::error('llm_failed', ['status' => 'timeout']);

            return response()->json(['error' => 'The model did not answer in time'], 504);
        } catch (RequestException $e) {
            Log::error('llm_failed', ['status' => $e->response->status()]);

            return response()->json(['error' => 'The model request failed'], 502);
        }

        return $data
            ? response()->json($data)
            : response()->json(['error' => 'Could not classify this message'], 422);
    }

    // Returns the answer if it matches the schema, otherwise null
    private function ask(string $text, bool $repair = false): ?array
    {
        $prompt = file_get_contents(base_path('Prompts/Triage-prompt-v1.md'));

        if ($repair) {
            $prompt .= "\nYour last answer was invalid. Return only JSON matching the schema.";
        }

        $start = microtime(true);

        $response = Http::withToken(config('services.llm.key'))
            ->timeout(30)
            ->retry([1000, 2000, 4000], when: fn($e) => $e instanceof ConnectionException
                || $e->response->status() === 429
                || $e->response->serverError())
            ->post(rtrim(config('services.llm.url'), '/') . '/chat/completions', [
                'model' => config('services.llm.model'),
                'temperature' => 0.2,
                'messages' => [
                    ['role' => 'system', 'content' => $prompt],
                    ['role' => 'user', 'content' => $text],
                ],
            ])
            ->throw();

        Log::info('llm_call', [
            'prompt_version' => 'triage-v1',
            'model' => config('services.llm.model'),
            'input_tokens' => $response->json('usage.prompt_tokens'),
            'output_tokens' => $response->json('usage.completion_tokens'),
            'duration_ms' => round((microtime(true) - $start) * 1000),
            'repair' => $repair,
        ]);

        // Keep only the {...} part of the answer
        preg_match('/\{.*\}/s', (string) $response->json('choices.0.message.content'), $match);
        $answer = Validator::make(json_decode($match[0] ?? '', true) ?? [], TriageSchema::rules());

        return $answer->fails() ? null : $answer->validated();
    }
}