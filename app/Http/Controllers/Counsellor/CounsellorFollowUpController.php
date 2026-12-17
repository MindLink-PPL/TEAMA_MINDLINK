<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\CounsellingFollowUp;
use App\Models\CounsellingRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CounsellorFollowUpController extends Controller
{
    private const WELLBEING_OPTIONS = [
        CounsellingFollowUp::WELLBEING_IMPROVING => 'Improving',
        CounsellingFollowUp::WELLBEING_STABLE => 'Stable',
        CounsellingFollowUp::WELLBEING_NEEDS_SUPPORT => 'Needs Support',
        CounsellingFollowUp::WELLBEING_URGENT => 'Priority Support',
    ];

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $stats = [
            'total' => CounsellingFollowUp::count(),
            'shared' => CounsellingFollowUp::where('is_shared', true)->count(),
            'needs_attention' => CounsellingFollowUp::whereIn('wellbeing_status', [
                CounsellingFollowUp::WELLBEING_NEEDS_SUPPORT,
                CounsellingFollowUp::WELLBEING_URGENT,
            ])->count(),
            'improving' => CounsellingFollowUp::where('wellbeing_status', CounsellingFollowUp::WELLBEING_IMPROVING)->count(),
            'upcoming' => CounsellingFollowUp::whereDate('next_follow_up_at', '>=', now()->toDateString())->count(),
        ];

        $query = CounsellingFollowUp::with(['student', 'counsellor', 'counsellingRequest'])
            ->latest('follow_up_date')
            ->latest('id');

        if (array_key_exists($status, self::WELLBEING_OPTIONS)) {
            $query->where('wellbeing_status', $status);
        } else {
            $status = 'all';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('follow_up_outcome', 'like', "%{$search}%")
                    ->orWhere('feedback_message', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('counsellingRequest', function ($rq) use ($search) {
                        $rq->where('student_code', 'like', "%{$search}%")
                            ->orWhere('concern', 'like', "%{$search}%");
                    });
            });
        }

        $followUps = $query->get();
        $statuses = self::WELLBEING_OPTIONS;

        return view('counsellor.follow-ups.index', compact('followUps', 'stats', 'status', 'search', 'statuses'));
    }

    public function create(Request $request): View
    {
        $selectedStudentId = $request->query('student_id');
        $selectedRequestId = $request->query('counselling_request_id');

        $students = User::whereHas('role', function ($q) {
            $q->whereIn('slug', ['user', 'student']);
        })->orderBy('name')->get();

        $requests = CounsellingRequest::with('user')->latest()->get();
        $statuses = self::WELLBEING_OPTIONS;

        return view('counsellor.follow-ups.create', compact(
            'students',
            'requests',
            'statuses',
            'selectedStudentId',
            'selectedRequestId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'counselling_request_id' => ['nullable', 'integer', 'exists:counselling_requests,id'],
            'wellbeing_status' => ['required', 'string', 'in:improving,stable,needs_support,urgent'],
            'follow_up_date' => ['required', 'date'],
            'follow_up_outcome' => ['required', 'string', 'max:3000'],
            'next_follow_up_at' => ['nullable', 'date', 'after_or_equal:follow_up_date'],
        ]);

        $counsellingRequest = null;
        if (! empty($validated['counselling_request_id'])) {
            $counsellingRequest = CounsellingRequest::find($validated['counselling_request_id']);
            if ($counsellingRequest && (int) $counsellingRequest->user_id !== (int) $validated['student_id']) {
                return back()
                    ->withInput()
                    ->withErrors(['counselling_request_id' => 'Selected counselling session does not belong to the chosen student.']);
            }
        }

        CounsellingFollowUp::create([
            'student_id' => $validated['student_id'],
            'counselling_request_id' => $counsellingRequest?->id,
            'counsellor_id' => $request->user()->id,
            'wellbeing_status' => $validated['wellbeing_status'],
            'follow_up_date' => $validated['follow_up_date'],
            'follow_up_outcome' => $validated['follow_up_outcome'],
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
            'is_shared' => false,
        ]);

        if ($counsellingRequest) {
            $counsellingRequest->follow_up_due = in_array($validated['wellbeing_status'], [
                CounsellingFollowUp::WELLBEING_NEEDS_SUPPORT,
                CounsellingFollowUp::WELLBEING_URGENT,
            ], true) || ! empty($validated['next_follow_up_at']);
            $counsellingRequest->save();
        }

        return redirect()
            ->route('counsellor.follow-ups.index')
            ->with('success', 'Student wellbeing follow-up recorded successfully.');
    }

    public function edit(CounsellingFollowUp $followUp): View
    {
        $followUp->load(['student', 'counsellor', 'counsellingRequest']);
        $statuses = self::WELLBEING_OPTIONS;

        return view('counsellor.follow-ups.edit', compact('followUp', 'statuses'));
    }

    public function update(Request $request, CounsellingFollowUp $followUp): RedirectResponse
    {
        $validated = $request->validate([
            'wellbeing_status' => ['required', 'string', 'in:improving,stable,needs_support,urgent'],
            'follow_up_date' => ['required', 'date'],
            'follow_up_outcome' => ['required', 'string', 'max:3000'],
            'next_follow_up_at' => ['nullable', 'date', 'after_or_equal:follow_up_date'],
        ]);

        // Only update PBI #28 monitoring fields so PBI #27/#29 feedback data stays intact
        $followUp->update([
            'counsellor_id' => $request->user()->id,
            'wellbeing_status' => $validated['wellbeing_status'],
            'follow_up_date' => $validated['follow_up_date'],
            'follow_up_outcome' => $validated['follow_up_outcome'],
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
        ]);

        if ($followUp->counsellingRequest) {
            $followUp->counsellingRequest->follow_up_due = in_array($validated['wellbeing_status'], [
                CounsellingFollowUp::WELLBEING_NEEDS_SUPPORT,
                CounsellingFollowUp::WELLBEING_URGENT,
            ], true) || ! empty($validated['next_follow_up_at']);
            $followUp->counsellingRequest->save();
        }

        return redirect()
            ->route('counsellor.follow-ups.index')
            ->with('success', 'Follow-up monitoring record updated.');
    }

    public function destroy(CounsellingFollowUp $followUp): RedirectResponse
    {
        $followUp->delete();

        return redirect()
            ->route('counsellor.follow-ups.index')
            ->with('success', 'Follow-up record removed.');
    }

    /**
     * PBI #29: Show feedback & recommendations form for a follow-up record.
     */
    public function editFeedback(CounsellingFollowUp $followUp): View
    {
        $followUp->load(['student', 'counsellor', 'counsellingRequest']);

        return view('counsellor.follow-ups.feedback', compact('followUp'));
    }

    /**
     * PBI #29: Save draft, share feedback/recommendations to student, or revert to private draft.
     */
    public function updateFeedback(Request $request, CounsellingFollowUp $followUp): RedirectResponse
    {
        $actionType = (string) $request->input('action_type', 'draft');
        $isSharing = $actionType === 'share';

        $validated = $request->validate([
            'action_type' => ['required', 'string', 'in:draft,share,unshare'],
            'feedback_message' => [$isSharing ? 'required' : 'nullable', 'string', 'max:3000'],
            'recommendations' => [$isSharing ? 'required' : 'nullable', 'string', 'max:3000'],
            'next_follow_up_at' => ['nullable', 'date'],
            'request_rereview' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['next_follow_up_at']) && $followUp->follow_up_date) {
            if ($validated['next_follow_up_at'] < $followUp->follow_up_date->format('Y-m-d')) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'next_follow_up_at' => 'Suggested check-in date cannot be earlier than the follow-up date (' . $followUp->follow_up_date->format('d M Y') . ').',
                    ]);
            }
        }

        $wasShared = (bool) $followUp->is_shared;
        $counsellingRequest = $followUp->counsellingRequest;

        if ($validated['action_type'] === 'unshare') {
            $followUp->update([
                'counsellor_id' => $request->user()->id,
                'feedback_message' => $validated['feedback_message'] ?? $followUp->feedback_message,
                'recommendations' => $validated['recommendations'] ?? $followUp->recommendations,
                'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
                'is_shared' => false,
                'shared_at' => null,
                'student_reviewed_at' => null,
            ]);

            return redirect()
                ->route('counsellor.follow-ups.index')
                ->with('success', 'Feedback reverted to private draft. It is no longer visible to the student.');
        }

        if ($validated['action_type'] === 'share') {
            $shouldResetReview = ! $wasShared || $request->boolean('request_rereview');

            $followUp->update([
                'counsellor_id' => $request->user()->id,
                'feedback_message' => $validated['feedback_message'],
                'recommendations' => $validated['recommendations'],
                'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
                'is_shared' => true,
                'shared_at' => now(),
                'student_reviewed_at' => $shouldResetReview ? null : $followUp->student_reviewed_at,
            ]);

            if ($counsellingRequest) {
                $counsellingRequest->student_notified_at = now();
                if (! empty($validated['next_follow_up_at'])) {
                    $counsellingRequest->follow_up_due = true;
                }
                $counsellingRequest->save();
            }

            $message = $wasShared
                ? 'Shared feedback and recommendations updated for the student.'
                : 'Feedback and recommendations shared! The student can now review them in their Feedback page.';

            return redirect()
                ->route('counsellor.follow-ups.index')
                ->with('success', $message);
        }

        // action_type === 'draft'
        $followUp->update([
            'counsellor_id' => $request->user()->id,
            'feedback_message' => $validated['feedback_message'] ?? null,
            'recommendations' => $validated['recommendations'] ?? null,
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
            'is_shared' => false,
        ]);

        return back()->with('success', 'Feedback draft saved privately. Click "Save & Share with Student" when ready.');
    }
}