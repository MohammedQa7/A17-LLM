<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('llm:hello')]
#[Description('Check that the model answers')]
class LLMHello extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {

        $res = Http::withToken(config('services.llm.key'))
            ->timeout(120)
            ->post(rtrim(config('services.llm.url'), '/') . '/chat/completions', [
                'model' => config('services.llm.model'),
                'messages' => [['role' => 'user', 'content' => 'Reply with exactly the word: ready']],
            ])
            ->throw();

        $this->line($res->json('choices.0.message.content'));
    }
}