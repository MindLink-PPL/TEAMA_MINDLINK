<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\ExternalProfessional;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReferralController extends Controller
{
    public function index()
    {
        $students = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['user', 'student']))
            ->orWhere('role', 'student')
            ->orderBy('name')
            ->get();

        $referrals = Referral::with(['student', 'professional'])
            ->where('counsellor_id', Auth::id())
            ->latest()
            ->get();

        return view('counsellor.referrals.index', compact('students', 'referrals'));
    }

    public function create(User $student)
    {
        $professionals = ExternalProfessional::orderBy('name')->get();
        $existingReferrals = Referral::with('professional')
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        return view('counsellor.referrals.create', compact('student', 'professionals', 'existingReferrals'));
    }

    public function store(Request $request, User $student)
    {
        $validated = $request->validate([
            'external_professional_id' => ['required', 'exists:external_professionals,id'],
            'reason' => ['required', 'string', 'min:5'],
        ], [
            'external_professional_id.required' => 'Please select an external mental health professional.',
        ]);

        Referral::create([
            'student_id' => $student->id,
            'counsellor_id' => Auth::id(),
            'external_professional_id' => $validated['external_professional_id'],
            'reason' => $validated['reason'],
            'status' => 'Active',
        ]);

        return redirect()->route('counsellor.referrals.create', $student)
            ->with('success', 'Referral successfully created and associated with the student.');
    }
}
