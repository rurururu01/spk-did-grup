<?php

namespace App\Http\Controllers;

use App\Services\InsightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsightController extends Controller
{
    public function __construct(
        protected InsightService $insightService
    ) {}

    /**
     * Menampilkan halaman Insight Analitik & Asisten AI Hybrid (Gemini API Opsional)
     */
    public function index(Request $request): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $analytics = $this->insightService->generateAnalytics($startDate, $endDate, $kategori);
        $geminiConfigured = $this->insightService->isGeminiConfigured();
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        $rawModel = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $geminiModel = str_starts_with($apiKey, 'gsk_')
            ? 'Groq ' . (! str_starts_with($rawModel, 'gemini-') ? $rawModel : 'openai/gpt-oss-120b')
            : $rawModel;

        return view('insight.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
            'analytics' => $analytics,
            'geminiConfigured' => $geminiConfigured,
            'geminiModel' => $geminiModel,
        ]);
    }

    /**
     * Endpoint AJAX untuk bertanya ke Asisten AI (Gemini API atau Fallback Lokal)
     */
    public function askAi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:1000'],
            'start_date' => ['nullable', 'string'],
            'end_date' => ['nullable', 'string'],
            'kategori' => ['nullable', 'string'],
        ]);

        $startDate = (string) ($validated['start_date'] ?? '2026-04-01');
        $endDate = (string) ($validated['end_date'] ?? '2026-09-30');
        $kategori = (string) ($validated['kategori'] ?? 'Semua');

        $result = $this->insightService->askGemini(
            $validated['question'],
            $startDate,
            $endDate,
            $kategori
        );

        return response()->json($result);
    }
}
