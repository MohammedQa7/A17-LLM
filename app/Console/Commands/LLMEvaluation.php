<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('llm:eval {url=http://localhost:8000/api/triage}')]
#[Description('Run the test cases through the endpoint')]
class LLMEvaluation extends Command
{
    public function handle(): void
    {
        $cases = json_decode(file_get_contents(base_path('evals/cases.json')), true);
        $passed = 0;

        foreach ($cases as $case) {
            $response = Http::timeout(150)->post($this->argument('url'), ['text' => $case['text']]);
            $got = $response->json('category') ?? 'error ' . $response->status();

            if ($got === $case['category']) {
                $passed++;
            } else {
                $this->line("FAIL: {$case['text']} (expected {$case['category']}, got {$got})");
            }
        }

        $percent = round($passed / count($cases) * 100);
        $this->line("Category: {$passed}/" . count($cases) . " ({$percent}%)");
    }
}