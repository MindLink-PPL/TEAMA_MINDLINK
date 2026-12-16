<?php

namespace App\Http\Controllers;

use App\Models\Quiz_Catalog;
use App\Models\Quiz_Options;
use App\Models\Quiz_Student_Result;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestionnaireController extends Controller
{
    protected GeminiService $geminiService;

    public function __construct(GeminiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    public function index()
    {
        $quizzes = Quiz_Catalog::withCount('questions')
            ->where('is_active', true)
            ->get();

        return view('quiz.index', compact('quizzes'));
    }

    public function show($id)
    {
        $quiz = Quiz_Catalog::with('questions.options')
            ->where('is_active', true)
            ->findOrFail($id);

        return view('quiz.show', compact('quiz'));
    }

    public function store(Request $request, $id)
    {
        $quiz = Quiz_Catalog::with('questions.options')->findOrFail($id);
        $answers = $this->validateAnswers($request, $quiz);

        $selectedOptions = Quiz_Options::whereIn('id', array_values($answers))->get()->keyBy('id');
        $totalScore = $selectedOptions->sum('points');
        [$maxScore, $answeredBreakdown] = $this->summarizeResponses($quiz, $answers, $selectedOptions);
        $distressLevel = $this->classifyDistressLevel($totalScore, $maxScore);

        $aiSummary = $this->geminiService->generateSummary(
            $quiz->title,
            $totalScore,
            $maxScore,
            $distressLevel,
            $answeredBreakdown
        );

        $result = Quiz_Student_Result::create([
            'user_id'        => Auth::id() ?? 1,
            'quiz_id'        => $quiz->id,
            'total_score'    => $totalScore,
            'max_score'      => $maxScore,
            'distress_level' => $distressLevel,
            'ai_summary'     => $aiSummary,
        ]);

        return redirect()->route('quiz.result', $result->id);
    }

    public function result($id)
    {
        $userId = Auth::id() ?? 1;
        $result = Quiz_Student_Result::with('quiz.questions.options')->findOrFail($id);

        if ($result->user_id !== $userId) {
            abort(403, 'Unauthorized access to this wellbeing result.');
        }

        $maxScore = $this->resolveMaxScore($result);
        $this->ensureAiSummary($result, $maxScore);

        return view('quiz.result', compact('result', 'maxScore'));
    }

    private function validateAnswers(Request $request, Quiz_Catalog $quiz): array
    {
        $rules = [];
        foreach ($quiz->questions as $question) {
            $rules["answers.{$question->id}"] = 'required|exists:quiz_options,id';
        }

        $validated = $request->validate($rules, [
            'answers.*.required' => 'Please answer all questions before submitting.',
        ]);

        return $validated['answers'];
    }

    private function summarizeResponses(Quiz_Catalog $quiz, array $answers, $selectedOptions): array
    {
        $maxScore = 0;
        $breakdown = [];

        foreach ($quiz->questions as $index => $question) {
            $maxScore += $question->options->max('points') ?? 3;
            $chosenOption = $selectedOptions->get($answers[$question->id] ?? null);

            if ($chosenOption) {
                $breakdown[] = ($index + 1) . ". {$question->question_text} -> Answered: \"{$chosenOption->option_text}\" ({$chosenOption->points} pts)";
            }
        }

        return [$maxScore, $breakdown];
    }

    private function classifyDistressLevel(int $totalScore, int $maxScore): string
    {
        $percentage = $maxScore > 0 ? ($totalScore / $maxScore) * 100 : 0;

        if ($percentage <= 33) {
            return 'Low';
        }

        return $percentage <= 66 ? 'Moderate' : 'High';
    }

    private function resolveMaxScore(Quiz_Student_Result $result): int
    {
        if (! is_null($result->max_score) && $result->max_score > 0) {
            return (int) $result->max_score;
        }

        $maxScore = 0;
        foreach ($result->quiz->questions as $question) {
            $maxScore += $question->options->max('points') ?? 3;
        }

        $result->max_score = $maxScore;
        $result->save();

        return $maxScore;
    }

    private function ensureAiSummary(Quiz_Student_Result $result, int $maxScore): void
    {
        if (! empty($result->ai_summary)) {
            return;
        }

        $result->ai_summary = $this->geminiService->generateSummary(
            $result->quiz->title,
            $result->total_score,
            $maxScore,
            $result->distress_level
        );
        $result->save();
    }

    public function history()
    {
        $userId = Auth::id() ?? 1;

        $pastResults = Quiz_Student_Result::with('quiz')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return view('quiz.history', compact('pastResults'));
    }
}