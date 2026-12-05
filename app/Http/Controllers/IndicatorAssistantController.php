<?php

namespace App\Http\Controllers;

use App\Services\IndicatorAssistant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class IndicatorAssistantController extends Controller
{
    public function __invoke(Request $request, IndicatorAssistant $assistant): JsonResponse
    {
        $input = $request->validate(['message' => ['required', 'string', 'max:600']]);
        try {
            return response()->json($assistant->answer($input['message']));
        } catch (\Throwable $exception) {
            // Do not log upstream request bodies or API credentials.
            return response()->json(['answer' => 'Asisten sedang tidak tersedia. Silakan coba lagi atau buka katalog indikator.', 'sources' => []], 503);
        }
    }
}
