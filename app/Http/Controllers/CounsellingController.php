<?php

namespace App\Http\Controllers;

use App\Models\Counsellor;
use App\Models\CounsellingRequest;
use App\Models\InformedConsent;
use App\Services\ConcernSeverityService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CounsellingController extends Controller
{
    public function create()
    {
        $counsellors = Counsellor::all();
        $bookedSlots = CounsellingRequest::whereIn('status', ['Under Review', 'Approved'])
            ->get(['counsellor_name', 'appointment_date', 'appointment_time']);

        $initialStep = (int) request('step', 1);
        $isAppointmentManager = request()->routeIs('student.appointments');
        $userId = auth()->id() ?? 1;
        $appointments = CounsellingRequest::where('user_id', $userId)
            ->orWhere('student_id', $userId)
            ->latest()
            ->get();

        $severityIndicators = ConcernSeverityService::clientIndicators();

        return view('counselling.request', compact(
            'counsellors',
            'bookedSlots',
            'initialStep',
            'isAppointmentManager',
            'appointments',
            'severityIndicators'
        ));
    }

    public function cancel(CounsellingRequest $counsellingRequest)
    {
        if (auth()->check() && $counsellingRequest->user_id && (int) $counsellingRequest->user_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        if (in_array($counsellingRequest->status, ['Confirmed', 'Approved', 'Completed', 'Completed & Notified'], true)) {
            return back()->with('error', 'Confirmed or approved counselling appointments cannot be cancelled.');
        }

        $counsellingRequest->update([
            'status' => 'Cancelled',
        ]);

        return back()->with('success', 'Counselling request has been cancelled.');
    }

    public function store(Request $request, ConcernSeverityService $severityService)
    {
        $validated = $request->validate([
            'concern' => 'required|string|min:10|max:1000',
            'goals' => 'nullable|string|max:500',
            'student_urgency' => 'nullable|in:auto,normal,moderate,urgent',
            'consent_agreed' => 'accepted',
            'counsellor_id' => 'required|exists:counsellors,counsellor_id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|in:09:00,10:00,13:30,15:00',
            'appointment_mode' => 'required|in:In person,Online Meeting',
        ], [
            'concern.required' => 'Please describe your concern before submitting.',
            'concern.min' => 'Your concern description must be at least 10 characters.',
            'concern.max' => 'Your concern description cannot exceed 1000 characters.',
            'goals.max' => 'Your goals cannot exceed 500 characters.',
            'student_urgency.in' => 'Please select a valid condition urgency option.',
            'consent_agreed.accepted' => 'You must accept the Informed Consent Agreement (UU PDP) to proceed.',
            'counsellor_id.exists' => 'The selected counsellor does not exist.',
            'appointment_date.after_or_equal' => 'Appointment date cannot be in the past.',
            'appointment_time.in' => 'Please select a valid available time slot.',
            'appointment_mode.in' => 'Session format must be either In person or Online Meeting.',
        ]);

        $counsellor = Counsellor::findOrFail($validated['counsellor_id']);
        $alreadyBooked = CounsellingRequest::where('counsellor_name', $counsellor->name)
            ->where('appointment_date', $validated['appointment_date'])
            ->where('appointment_time', $validated['appointment_time'])
            ->whereIn('status', ['Under Review', 'Approved'])
            ->exists();

        if ($alreadyBooked) {
            return back()->withInput()->withErrors([
                'appointment_time' => "The {$validated['appointment_time']} slot with {$counsellor->name} on {$validated['appointment_date']} is already booked."
            ]);
        }

        $userId = auth()->id() ?? 1;
        $existingCode = CounsellingRequest::where('user_id', $userId)
            ->whereNotNull('student_code')
            ->value('student_code');
        $studentCode = $existingCode ?: ('ST-' . (200 + $userId));

        InformedConsent::updateOrCreate(
            [
                'user_id' => $userId,
                'policy_version' => InformedConsent::CURRENT_VERSION,
            ],
            [
                'agreed_at' => now(),
            ]
        );

        $assessment = $severityService->assess(
            $validated['concern'],
            $validated['goals'] ?? null,
            $validated['student_urgency'] ?? 'auto'
        );

        CounsellingRequest::create([
            'user_id' => $userId,
            'student_id' => $userId,
            'student_code' => $studentCode,
            'counsellor_name' => $counsellor->name,
            'concern' => $validated['concern'],
            'goals' => $validated['goals'] ?? '',
            'consent_accepted_at' => now(),
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'appointment_mode' => $validated['appointment_mode'],
            'status' => 'Under Review',
            'priority' => $assessment['priority'],
            'severity_level' => $assessment['severity_level'],
            'urgency_flag' => $assessment['urgency_flag'],
            'flag_reason' => $assessment['flag_reason'],
            'student_urgency' => $validated['student_urgency'] ?? 'auto',
            'follow_up_due' => $assessment['follow_up_due'],
            'submitted_label' => Str::limit($validated['concern'], 40) . ' • appointment ' . $validated['appointment_time'],
        ]);

        $successMessage = $assessment['urgency_flag']
            ? 'Counselling request successfully sent! Your condition has been flagged for priority counsellor attention.'
            : 'Counselling request successfully sent!';

        return redirect()->route('counselling.request')
            ->with('success', $successMessage)
            ->with('urgency_flagged', $assessment['urgency_flag'])
            ->with('severity_level', $assessment['severity_level']);
    }
}
