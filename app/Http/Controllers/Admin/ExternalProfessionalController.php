<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExternalProfessional;
use Illuminate\Http\Request;

class ExternalProfessionalController extends Controller
{
    public function index()
    {
        $professionals = ExternalProfessional::latest()->get();
        return view('admin.professionals.index', compact('professionals'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'specialization' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'clinic_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ], [
            'email.required' => 'Required contact information must be completed.',
            'phone.required' => 'Required contact information must be completed.',
        ]);

        ExternalProfessional::create($validated);

        return redirect()->route('admin.professionals.index')
            ->with('success', 'External professional added to the directory.');
    }

    public function update(Request $request, ExternalProfessional $professional)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'specialization' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'clinic_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ], [
            'email.required' => 'Required contact information must be completed.',
            'phone.required' => 'Required contact information must be completed.',
        ]);

        $professional->update($validated);

        return redirect()->route('admin.professionals.index')
            ->with('success', 'Professional information updated successfully.');
    }
}
