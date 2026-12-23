<?php

namespace Tests\Browser;

use App\Models\ExternalProfessional;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi41DirectoryTest extends DuskTestCase
{
    public function test_tc_referral_005_admin_can_add_and_update_professional(): void
    {
        $admin = User::whereHas('role', fn($q) => $q->where('slug', 'admin'))->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/professionals')
                ->click('@add-professional-btn')
                ->type('name', 'Dr. Maya Santoso')
                ->type('specialization', 'Clinical Psychologist')
                ->type('email', 'maya@clinic.id')
                ->type('phone', '081234567890')
                ->click('@save-professional-btn')
                ->assertSee('Dr. Maya Santoso')
                ->assertSee('External professional added to the directory.');

            $prof = ExternalProfessional::where('name', 'Dr. Maya Santoso')->firstOrFail();

            $browser->click('@edit-professional-' . $prof->id)
                ->type('phone', '089876543210')
                ->click('@save-changes-btn')
                ->assertSee('089876543210')
                ->assertSee('Professional information updated successfully.');
        });
    }

    public function test_tc_referral_006_validation_when_contact_missing(): void
    {
        $admin = User::whereHas('role', fn($q) => $q->where('slug', 'admin'))->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/professionals')
                ->click('@add-professional-btn')
                ->type('name', 'Incomplete Doctor')
                ->type('specialization', 'Therapist')
                ->click('@save-professional-btn')
                ->assertSee('Required contact information must be completed.');
        });
    }
}
