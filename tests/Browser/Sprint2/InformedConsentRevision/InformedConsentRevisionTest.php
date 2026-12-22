<?php

namespace Tests\Browser\Sprint2\InformedConsentRevision;

use App\Models\InformedConsent;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class InformedConsentRevisionTest extends DuskTestCase
{
    private function student(): User
    {
        return User::where('email', 'student@gmail.com')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@gmail.com')->firstOrFail();
    }

    private function clickAndAcceptConfirm(Browser $browser, string $selector): void
    {
        $element = $browser->element($selector);
        $this->assertNotNull($element, "Confirm button [{$selector}] not found.");
        $browser->driver->executeScript(
            "arguments[0].scrollIntoView({ block: 'center', inline: 'nearest' });",
            [$element]
        );
        $element->click();
        $browser->waitForDialog(5)->acceptDialog();
    }
    public function test_tc_consent_001_student_submits_informed_consent(): void
    {
        $student = $this->student();

        InformedConsent::where('user_id', $student->id)
            ->where('policy_version', InformedConsent::CURRENT_VERSION)
            ->delete();

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/informed-consent')
                ->waitForText('Informed Consent Agreement')
                ->assertSee('Not Submitted')
                ->check('input[name="is_agreed"]')
                ->press('Submit Informed Consent')
                ->waitForText('Success! Informed consent has been submitted and is now active.')
                ->assertSee('Active & Agreed')
                ->assertSee(InformedConsent::CURRENT_VERSION);
        });

        $record = InformedConsent::where('user_id', $student->id)
            ->where('policy_version', InformedConsent::CURRENT_VERSION)
            ->first();

        $this->assertNotNull($record);
        $this->assertSame(InformedConsent::STATUS_ACTIVE, $record->status);
    }

    public function test_tc_consent_002_student_withdraws_active_consent(): void
    {
        $student = $this->student();

        $consent = InformedConsent::updateOrCreate(
            [
                'user_id' => $student->id,
                'policy_version' => InformedConsent::CURRENT_VERSION,
            ],
            [
                'status' => InformedConsent::STATUS_ACTIVE,
                'agreed_at' => now(),
                'withdrawn_at' => null,
                'revoked_at' => null,
            ]
        );

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/informed-consent')
                ->waitForText('Active & Agreed');

            $this->clickAndAcceptConfirm($browser, "form[onsubmit*='withdraw your informed consent'] button[type='submit']");

            $browser->waitForText('Your informed consent has been withdrawn.')
                ->assertSee('Withdrawn on');
        });

        $this->assertSame(InformedConsent::STATUS_WITHDRAWN, $consent->fresh()->status);
        $this->assertNotNull($consent->fresh()->withdrawn_at);
    }

    public function test_tc_consent_003_unchecked_consent_shows_validation_error(): void
    {
        $student = $this->student();

        InformedConsent::where('user_id', $student->id)
            ->where('policy_version', InformedConsent::CURRENT_VERSION)
            ->delete();

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/informed-consent')
                ->waitForText('Informed Consent Agreement')
                ->assertNotChecked('input[name="is_agreed"]')
                ->press('Submit Informed Consent')
                ->waitForText('You must read and agree to the data usage terms before proceeding.')
                ->assertSee('You must read and agree to the data usage terms before proceeding.');
        });

        $this->assertNull(
            InformedConsent::where('user_id', $student->id)
                ->where('policy_version', InformedConsent::CURRENT_VERSION)
                ->first()
        );
    }

    public function test_tc_admin_consent_001_admin_views_and_filters_consent_records(): void
    {
        $student = $this->student();
        $admin = $this->admin();

        InformedConsent::updateOrCreate(
            [
                'user_id' => $student->id,
                'policy_version' => InformedConsent::CURRENT_VERSION,
            ],
            [
                'status' => InformedConsent::STATUS_ACTIVE,
                'agreed_at' => now(),
                'withdrawn_at' => null,
                'revoked_at' => null,
            ]
        );

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/consents')
                ->waitForText('Student Consent Records')
                ->assertSee('Informed Consent Management')
                ->select('select[name="status"]', 'active')
                ->waitUntil("window.location.search.includes('status=active')")
                ->assertQueryStringHas('status', 'active')
                ->assertSee(InformedConsent::CURRENT_VERSION)
                ->select('select[name="status"]', 'revoked')
                ->waitUntil("window.location.search.includes('status=revoked')")
                ->assertQueryStringHas('status', 'revoked')
                ->assertDontSee('SQLSTATE')
                ->assertDontSee('Whoops')
                ->select('select[name="status"]', '')
                ->waitUntil("!window.location.search.includes('status=revoked')")
                ->assertSee('Student Consent Records');
        });
    }

    public function test_tc_admin_consent_002_admin_revokes_student_consent(): void
    {
        $student = $this->student();
        $admin = $this->admin();

        $consent = InformedConsent::updateOrCreate(
            [
                'user_id' => $student->id,
                'policy_version' => InformedConsent::CURRENT_VERSION,
            ],
            [
                'status' => InformedConsent::STATUS_ACTIVE,
                'agreed_at' => now(),
                'withdrawn_at' => null,
                'revoked_at' => null,
            ]
        );
        $consent->touch();

        $this->browse(function (Browser $browser) use ($admin, $student, $consent) {
            $browser->loginAs($admin)
                ->visit('/admin/consents')
                ->waitForText('Student Consent Records');

            $this->clickAndAcceptConfirm($browser, "form[onsubmit*='record #{$consent->id}'] button[type='submit']");

            $browser->waitForText('has been revoked.')
                ->assertSee('Revoked');

            $browser->loginAs($student)
                ->visit('/informed-consent')
                ->waitForText('Revoked by Admin')
                ->assertSee('Revoked on');
        });

        $this->assertSame(InformedConsent::STATUS_REVOKED, $consent->fresh()->status);
        $this->assertNotNull($consent->fresh()->revoked_at);
    }
}