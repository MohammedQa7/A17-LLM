<?php

namespace App\Http\Controllers;

use App\LLM\TriageSchema;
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

        $res = Http::withToken(config('services.llm.key'))
            ->timeout(320)
            ->post(rtrim(config('services.llm.url'), '/') . '/chat/completions', [
                'model' => config('services.llm.model'),
                'temperature' => 0.2,
                'messages' => [
                    ['role' => 'system', 'content' => file_get_contents(base_path('Prompts/Triage-prompt-v1.md'))],
                    // User content stays in its own message, JSON-encoded
                    ['role' => 'user', 'content' => json_encode(['text' => $request->input('text')])],
                ],
            ])
            ->throw();

        // Raw model text for now, not validated yet
        return response($res->json('choices.0.message.content'))->header('Content-Type', 'text/plain');
    }
}