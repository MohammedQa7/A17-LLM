<?php

namespace App\Http\Controllers;

use App\Llm\TriageSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class TriageController extends Controller
{
    public function __invoke(Request $request)
    {
        $input = Validator::make($request->all(), [
            'text' => ['required', 'string', 'max:2000'],
        ]);

        if ($input->fails()) {
            return response()->json(['error' => $input->errors()->first(), 'field' => 'text'], 400);
        }

        if (config('services.llm.stub')) {
            return response()->json(TriageSchema::stub());
        }

        $messages = [
            ['role' => 'system', 'content' => file_get_contents(base_path('prompts/triage-v1.md'))],
            ['role' => 'user', 'content' => json_encode(['text' => $request->input('text')])],
        ];

        // 1. Ask, then check the answer
        $raw = $this->ask($messages);
        [$data, $error] = $this->check($raw);

        // 2. If it is bad, ask once more and say why
        if ($error) {
            $messages[] = ['role' => 'assistant', 'content' => $raw];
            $messages[] = ['role' => 'user', 'content' => "Your previous answer was rejected for this reason: {$error} Return only corrected JSON matching the schema."];

            $raw = $this->ask($messages);
            [$data, $error] = $this->check($raw);
        }

        // 3. Still bad: never send the raw answer
        if ($error) {
            return response()->json(['error' => 'Could not classify this message'], 422);
        }

        return response()->json($data);
    }

    private function ask(array $messages): string
    {
        return (string) Http::withToken(config('services.llm.key'))
            ->timeout(120)
            ->post(rtrim(config('services.llm.url'), '/') . '/chat/completions', [
                'model' => config('services.llm.model'),
                'temperature' => 0.2,
                'messages' => $messages,
            ])
            ->throw()
            ->json('choices.0.message.content');
    }

    // Returns [data, null] if good, or [null, error] if bad
    private function check(string $raw): array
    {
        // Keep only the {...} part, dropping code fences and extra words
        preg_match('/\{.*\}/s', $raw, $match);
        $data = json_decode($match[0] ?? '', true);

        if (!is_array($data)) {
            return [null, 'The answer was not valid JSON.'];
        }

        $result = Validator::make($data, TriageSchema::rules());

        return $result->fails()
            ? [null, $result->errors()->first()]
            : [$result->validated(), null];
    }
}