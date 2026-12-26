<?php

namespace App\LLM;

use Illuminate\Validation\Rule;

class TriageSchema
{
    public const CATEGORIES = ['billing', 'bug', 'feature', 'other'];

    public const URGENCIES = ['low', 'normal', 'high'];

    public static function rules(): array
    {
        return [
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'urgency' => ['required', Rule::in(self::URGENCIES)],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'reason' => ['required', 'string', 'max:200'],
        ];
    }

    public static function stub(): array
    {
        return [
            'category' => 'billing',
            'urgency' => 'normal',
            'confidence' => 0.9,
            'reason' => 'The message mentions a charge.',
        ];
    }
}