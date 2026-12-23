<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use Illuminate\Support\Facades\Auth;

class ReferralController extends Controller
{
    public function index()
    {
        $referrals = Referral::with(['professional', 'counsellor'])
            ->where('student_id', Auth::id())
            ->latest()
            ->get();

        return view('student.referrals.index', compact('referrals'));
    }
}
