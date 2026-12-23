<?php

namespace App\Http\Controllers;

use App\Models\InformedConsent;
use App\Models\User;
use Illuminate\Http\Request;

class InformedConsentController extends Controller
{
    public function index(Request $request)
    {
        $query = InformedConsent::with('user')->latest('updated_at');

        if ($request->filled('status') && in_array($request->status, ['active', 'withdrawn', 'revoked'], true)) {
            $query->where('status', $request->status);
        }

        $consents = $query->get();

        return view('admin-consents', compact('consents'));
    }

    public function show()
    {
        $userId = auth()->id() ?? User::value('id') ?? 1;

        $consent = InformedConsent::where('user_id', $userId)
            ->where('policy_version', InformedConsent::CURRENT_VERSION)
            ->first();

        return view('student.consent', compact('consent'));
    }

    public function store(Request $request)
    {
        if (! $request->has('is_agreed') && $request->has('consent_agreed')) {
            $request->merge(['is_agreed' => $request->input('consent_agreed')]);
        }

        $request->validate([
            'is_agreed' => 'accepted',
        ], [
            'is_agreed.accepted' => 'You must read and agree to the data usage terms before proceeding.',
        ]);

        $userId = auth()->id() ?? User::value('id') ?? 1;

        InformedConsent::updateOrCreate(
            [
                'user_id' => $userId,
                'policy_version' => InformedConsent::CURRENT_VERSION,
            ],
            [
                'status' => InformedConsent::STATUS_ACTIVE,
                'agreed_at' => now(),
                'withdrawn_at' => null,
                'revoked_at' => null,
            ]
        );

        return back()->with('success', 'Success! Informed consent has been submitted and is now active.');
    }

    public function withdraw(Request $request)
    {
        $userId = auth()->id() ?? User::value('id') ?? 1;

        $consent = InformedConsent::where('user_id', $userId)
            ->where('policy_version', InformedConsent::CURRENT_VERSION)
            ->first();

        if (! $consent || $consent->status !== InformedConsent::STATUS_ACTIVE) {
            return back()->with('error', 'No active informed consent found to withdraw.');
        }

        $consent->update([
            'status' => InformedConsent::STATUS_WITHDRAWN,
            'withdrawn_at' => now(),
        ]);

        return back()->with('success', 'Your informed consent has been withdrawn. You must re-accept consent before booking new counselling sessions.');
    }

    public function update(Request $request, InformedConsent $informedConsent)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,withdrawn,revoked',
            'policy_version' => 'required|string|max:50',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $updates = [
            'status' => $validated['status'],
            'policy_version' => $validated['policy_version'],
            'admin_notes' => $validated['admin_notes'] ?? null,
        ];

        if ($validated['status'] === InformedConsent::STATUS_ACTIVE) {
            $updates['agreed_at'] = $informedConsent->agreed_at ?? now();
            $updates['withdrawn_at'] = null;
            $updates['revoked_at'] = null;
        } elseif ($validated['status'] === InformedConsent::STATUS_WITHDRAWN) {
            $updates['withdrawn_at'] = $informedConsent->withdrawn_at ?? now();
        } elseif ($validated['status'] === InformedConsent::STATUS_REVOKED) {
            $updates['revoked_at'] = $informedConsent->revoked_at ?? now();
        }

        $informedConsent->update($updates);

        return back()->with('success', 'Student informed consent record #' . $informedConsent->id . ' has been updated.');
    }

    public function revoke(Request $request, InformedConsent $informedConsent)
    {
        if ($informedConsent->status === InformedConsent::STATUS_REVOKED) {
            return back()->with('error', 'This consent record is already revoked.');
        }

        $informedConsent->update([
            'status' => InformedConsent::STATUS_REVOKED,
            'revoked_at' => now(),
            'admin_notes' => $request->input('admin_notes') ?: ($informedConsent->admin_notes ?? 'Revoked by administrator.'),
        ]);

        return back()->with('success', 'Consent record #' . $informedConsent->id . ' has been revoked.');
    }
}