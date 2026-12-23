<?php

namespace Tests\Browser;

use App\Models\ExternalProfessional;
use App\Models\Referral;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi40StudentReferralTest extends DuskTestCase
{
    public function test_tc_referral_003_student_can_view_referral_contact_details(): void
    {
        $student = User::whereHas('role', fn($q) => $q->where('slug', 'student'))->firstOrFail();
        $counsellor = User::whereHas('role', fn($q) => $q->where('slug', 'counsellor'))->firstOrFail();
        $prof = ExternalProfessional::firstOrCreate(
            ['email' => 'contact@therapy.id'],
            ['name' => 'Dr. Sari Wulandari', 'specialization' => 'Psychologist', 'phone' => '081999888777']
        );

        $referral = Referral::create([
            'student_id' => $student->id,
            'counsellor_id' => $counsellor->id,
            'external_professional_id' => $prof->id,
            'reason' => 'Continued anxiety support.',
        ]);

        $this->browse(function (Browser $browser) use ($student, $referral) {
            $browser->loginAs($student)
                ->visit('/referrals')
                ->click('@referral-card-' . $referral->id)
                ->assertSee('Dr. Sari Wulandari')
                ->assertSee('contact@therapy.id')
                ->assertSee('081999888777');
        });
    }

    public function test_tc_referral_004_student_sees_empty_state_when_no_referrals(): void
    {
        $student = User::factory()->create();
        Referral::where('student_id', $student->id)->delete();

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/referrals')
                ->assertSee('No referrals are available');
        });
    }
}
