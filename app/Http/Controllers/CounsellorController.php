<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Availability;
use App\Models\CounsellingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CounsellorController extends Controller
{
    public function index()
    {
        $requests = CounsellingRequest::orderBy('created_at', 'desc')
            ->get()
            ->sortBy(function (CounsellingRequest $req) {
                $isPending = ! in_array($req->status, ['Approved', 'Declined', 'Completed', 'Completed & Notified'], true);
                $urgentPendingRank = ($isPending && $req->is_urgent_flagged) ? 0 : 1;

                return sprintf(
                    '%d-%d-%010d',
                    $urgentPendingRank,
                    $req->severityRank(),
                    10000000000 - ($req->created_at?->timestamp ?? 0)
                );
            })
            ->values();

        $urgentPendingCount = $requests->filter(function (CounsellingRequest $req) {
            return $req->is_urgent_flagged
                && ! in_array($req->status, ['Approved', 'Declined', 'Completed', 'Completed & Notified'], true);
        })->count();

        $appointments = auth()->check()
            ? Appointment::with('student:id,name,email')
                ->where('counsellor_id', auth()->id())
                ->orderBy('date')
                ->orderBy('time')
                ->get()
            : collect();

        $availabilities = auth()->check()
            ? Availability::where('counsellor_id', auth()->id())
                ->orderBy('date')
                ->orderBy('time')
                ->get()
            : collect();

            $notifications = auth()->user()
    ->notifications()
    ->latest()
    ->take(5)
    ->get();

$unreadCount = auth()->user()
    ->unreadNotifications()
    ->count();
        return view('counsellor.dashboard', compact('urgentPendingCount', 'requests',
    'appointments',
    'availabilities',
    'notifications',
    'unreadCount'));
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:Under Review,Approved,Declined,Completed',
            'counsellor_notes' => 'required_if:status,Declined|nullable|string|max:1000',
            'severity_level' => 'nullable|in:normal,moderate,high,critical',
        ], [
            'status.required' => 'Action status is required.',
            'status.in' => 'Invalid status action selected.',
            'counsellor_notes.required_if' => 'Assessment / referral notes are required when declining a request.',
            'counsellor_notes.max' => 'Assessment notes cannot exceed 1000 characters.',
            'severity_level.in' => 'Invalid severity level selected.',
        ]);

        $counsellingRequest = CounsellingRequest::where('id', $id)
            ->orWhere('request_id', $id)
            ->firstOrFail();

        if (in_array($counsellingRequest->status, ['Approved', 'Declined'])) {
            return back()->withErrors([
                'status' => "Request #{$id} has already been finalized ({$counsellingRequest->status}) and cannot be modified."
            ]);
        }

        $updateData = [
            'status' => $validated['status'],
            'counsellor_notes' => $validated['counsellor_notes'] ?? null,
        ];

        if (auth()->check()) {
            $updateData['counsellor_id'] = auth()->id();
        }

        if (! empty($validated['severity_level'])) {
            $isUrgent = in_array($validated['severity_level'], ['high', 'critical'], true);
            $updateData['severity_level'] = $validated['severity_level'];
            $updateData['urgency_flag'] = $isUrgent;
            $updateData['follow_up_due'] = $isUrgent;
            if ($validated['status'] !== 'Completed') {
                $updateData['priority'] = $isUrgent ? 'High priority' : 'Scheduled';
            }
        }

        if ($validated['status'] === 'Completed') {
            $updateData['priority'] = 'Completed';
        }

        $counsellingRequest->update($updateData);

        return back()->with('success', "Request #{$id} updated to {$validated['status']}.");
    }
}