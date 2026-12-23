<?php

namespace Tests\Browser;

use App\Models\ExternalProfessional;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi39ReferralCreationTest extends DuskTestCase
{
    public function test_tc_referral_001_counsellor_can_create_referral(): void
    {
        $counsellor = User::whereHas('role', fn($q) => $q->where('slug', 'counsellor'))->firstOrFail();
        $student = User::whereHas('role', fn($q) => $q->where('slug', 'student'))->firstOrFail();
        $prof = ExternalProfessional::firstOrCreate(
            ['email' => 'referral-doc@clinic.id'],
            ['name' => 'Dr. Andi Wijaya', 'specialization' => 'Psychiatrist', 'phone' => '081122334455']
        );

        $this->browse(function (Browser $browser) use ($counsellor, $student, $prof) {
            $browser->loginAs($counsellor)
                ->visit("/counsellor/students/{$student->id}/referrals")
                ->select('external_professional_id', (string) $prof->id)
                ->assertSee('Dr. Andi Wijaya')
                ->type('reason', 'Needs specialized anxiety evaluation and ongoing therapy.')
                ->click('@submit-referral-btn')
                ->assertSee('Referral successfully created and associated with the student.');
        });
    }

    public function test_tc_referral_002_validation_when_no_professional_selected(): void
    {
        $counsellor = User::whereHas('role', fn($q) => $q->where('slug', 'counsellor'))->firstOrFail();
        $student = User::whereHas('role', fn($q) => $q->where('slug', 'student'))->firstOrFail();

        $this->browse(function (Browser $browser) use ($counsellor, $student) {
            $browser->loginAs($counsellor)
                ->visit("/counsellor/students/{$student->id}/referrals")
                ->type('reason', 'Needs external follow-up.')
                ->click('@submit-referral-btn')
                ->assertSee('Please select an external mental health professional.');
        });
    }
}
