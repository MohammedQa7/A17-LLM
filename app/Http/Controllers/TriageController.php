<?php

namespace App\Http\Controllers;

use App\LLM\TriageSchema;
use Illuminate\Http\Request;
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

        return response()->json(['error' => 'Model call not implemented yet'], 501);
    }
}