<?php

namespace App\Http\Controllers;

use App\Models\CounsellingFollowUp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentFeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user();
        $filter = $request->query('filter', 'all');

        $baseQuery = CounsellingFollowUp::sharedForStudent($student->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'unreviewed' => (clone $baseQuery)->whereNull('student_reviewed_at')->count(),
            'reviewed' => (clone $baseQuery)->whereNotNull('student_reviewed_at')->count(),
        ];

        $query = CounsellingFollowUp::with(['counsellingRequest', 'counsellor'])
            ->sharedForStudent($student->id)
            ->latest('shared_at')
            ->latest('id');

        if ($filter === 'unreviewed') {
            $query->whereNull('student_reviewed_at');
        } elseif ($filter === 'reviewed') {
            $query->whereNotNull('student_reviewed_at');
        } else {
            $filter = 'all';
        }

        $feedbacks = $query->get();

        return view('student.feedback.index', compact('feedbacks', 'filter', 'stats'));
    }

    public function show(Request $request, CounsellingFollowUp $followUp): View
    {
        abort_unless(
            (int) $followUp->student_id === (int) $request->user()->id && $followUp->is_shared,
            403
        );

        $followUp->load(['counsellingRequest', 'counsellor']);

        return view('student.feedback.show', compact('followUp'));
    }

    public function markReviewed(Request $request, CounsellingFollowUp $followUp): RedirectResponse
    {
        abort_unless(
            (int) $followUp->student_id === (int) $request->user()->id && $followUp->is_shared,
            403
        );

        if (! $followUp->student_reviewed_at) {
            $followUp->update([
                'student_reviewed_at' => now(),
            ]);
        }

        return back()->with('success', 'Feedback and guidance marked as reviewed.');
    }
}