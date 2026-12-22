<?php

namespace Tests\Browser\Sprint2\FollowUpAndFeedback;

use App\Models\CounsellingFollowUp;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Throwable;

class FollowUpFeedbackTest extends DuskTestCase
{
    /** @var array<int, int> */
    private array $createdFollowUpIds = [];

    protected function tearDown(): void
    {
        try {
            if (! empty($this->createdFollowUpIds)) {
                CounsellingFollowUp::whereIn('id', $this->createdFollowUpIds)->delete();
            }
            CounsellingFollowUp::where('follow_up_outcome', 'like', 'DUSK-%')->delete();
        } catch (Throwable) {
            // Avoid hiding test assertions during cleanup.
        }

        $this->createdFollowUpIds = [];

        parent::tearDown();
    }

    private function student(): User
    {
        return User::where('email', 'student@gmail.com')->firstOrFail();
    }

    private function counsellor(): User
    {
        return User::whereHas('role', function ($q) {
            $q->where('slug', 'counsellor');
        })->firstOrFail();
    }

    private function createFollowUp(array $overrides = []): CounsellingFollowUp
    {
        $student = $this->student();
        $counsellor = $this->counsellor();

        $record = CounsellingFollowUp::create(array_merge([
            'student_id' => $student->id,
            'counsellor_id' => $counsellor->id,
            'wellbeing_status' => CounsellingFollowUp::WELLBEING_STABLE,
            'follow_up_date' => now()->toDateString(),
            'follow_up_outcome' => 'DUSK-INTERNAL-DEFAULT',
            'feedback_message' => null,
            'recommendations' => null,
            'next_follow_up_at' => now()->addDays(7)->toDateString(),
            'is_shared' => false,
            'shared_at' => null,
            'student_reviewed_at' => null,
        ], $overrides));

        $this->createdFollowUpIds[] = $record->id;

        return $record;
    }

    private function setDateInput(Browser $browser, string $selector, string $value): void
    {
        $browser->driver->executeScript(
            "const el = document.querySelector(arguments[0]); el.value = arguments[1]; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));",
            [$selector, $value]
        );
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
    public function test_tc_feedback_001_student_reads_and_reviews_shared_feedback(): void
    {
        $student = $this->student();
        $followUp = $this->createFollowUp([
            'wellbeing_status' => CounsellingFollowUp::WELLBEING_IMPROVING,
            'follow_up_outcome' => 'DUSK-INTERNAL-SECRET-001',
            'feedback_message' => 'DUSK-FEEDBACK-001 Great progress during our session.',
            'recommendations' => 'DUSK-REC-001 Practice breathing exercises daily.',
            'is_shared' => true,
            'shared_at' => now(),
            'student_reviewed_at' => null,
        ]);

        $this->browse(function (Browser $browser) use ($student, $followUp) {
            $browser->loginAs($student)
                ->visit('/student/feedback')
                ->waitForText('Counsellor Feedback & Guidance')
                ->assertSee('DUSK-FEEDBACK-001')
                ->assertDontSee('DUSK-INTERNAL-SECRET-001')
                ->click("a[href\$='/student/feedback/{$followUp->id}']")
                ->waitForText('Post-Session Guidance Detail')
                ->assertSee('DUSK-FEEDBACK-001 Great progress during our session.')
                ->assertSee('DUSK-REC-001 Practice breathing exercises daily.')
                ->assertDontSee('DUSK-INTERNAL-SECRET-001')
                ->press('Mark as Reviewed')
                ->waitForText('Marked as Reviewed')
                ->assertSee('Marked as Reviewed');
        });

        $this->assertNotNull($followUp->fresh()->student_reviewed_at);
    }

    public function test_tc_feedback_002_student_filters_feedback_tabs(): void
    {
        $student = $this->student();
        $this->createFollowUp([
            'feedback_message' => 'DUSK-FILTER-UNREVIEWED',
            'is_shared' => true,
            'shared_at' => now(),
            'student_reviewed_at' => null,
        ]);
        $this->createFollowUp([
            'feedback_message' => 'DUSK-FILTER-REVIEWED',
            'is_shared' => true,
            'shared_at' => now(),
            'student_reviewed_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/student/feedback')
                ->waitForText('Counsellor Feedback & Guidance')
                ->assertSee('DUSK-FILTER-UNREVIEWED')
                ->assertSee('DUSK-FILTER-REVIEWED')
                ->clickLink('Unreviewed')
                ->waitUntil("window.location.search.includes('filter=unreviewed')")
                ->assertSee('DUSK-FILTER-UNREVIEWED')
                ->assertDontSee('DUSK-FILTER-REVIEWED')
                ->clickLink('Reviewed')
                ->waitUntil("window.location.search.includes('filter=reviewed')")
                ->assertSee('DUSK-FILTER-REVIEWED')
                ->assertDontSee('DUSK-FILTER-UNREVIEWED');
        });
    }

    public function test_tc_feedback_003_student_blocked_from_private_draft_feedback(): void
    {
        $student = $this->student();
        $draft = $this->createFollowUp([
            'follow_up_outcome' => 'DUSK-PRIVATE-OUTCOME-003',
            'feedback_message' => 'DUSK-PRIVATE-DRAFT-003',
            'is_shared' => false,
            'shared_at' => null,
        ]);

        $this->browse(function (Browser $browser) use ($student, $draft) {
            $browser->loginAs($student)
                ->visit("/student/feedback/{$draft->id}")
                ->assertSee('403')
                ->assertDontSee('DUSK-PRIVATE-DRAFT-003')
                ->assertDontSee('DUSK-PRIVATE-OUTCOME-003');
        });
    }

    public function test_tc_followup_001_counsellor_creates_followup(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellor();
        $today = now()->toDateString();
        $nextWeek = now()->addDays(7)->toDateString();

        $this->browse(function (Browser $browser) use ($counsellor, $student, $today, $nextWeek) {
            $browser->loginAs($counsellor)
                ->visit('/counsellor/follow-ups')
                ->waitForText('Wellbeing Follow-Ups')
                ->clickLink('+ Log New Follow-Up')
                ->waitForText('Log Student Wellbeing Follow-Up')
                ->select('#student_id', (string) $student->id)
                ->select('#wellbeing_status', 'needs_support');

            $this->setDateInput($browser, '#follow_up_date', $today);
            $this->setDateInput($browser, '#next_follow_up_at', $nextWeek);

            $browser->type('#follow_up_outcome', 'DUSK-CREATE-001 Student needs follow-up check-in.')
                ->press('Save Follow-Up Record')
                ->waitForText('Student wellbeing follow-up recorded successfully.')
                ->assertSee('DUSK-CREATE-001')
                ->assertSee('Internal Only')
                ->assertSee('Not Shared');
        });

        $created = CounsellingFollowUp::where('follow_up_outcome', 'DUSK-CREATE-001 Student needs follow-up check-in.')->first();
        $this->assertNotNull($created);
        $this->createdFollowUpIds[] = $created->id;
        $this->assertSame(CounsellingFollowUp::WELLBEING_NEEDS_SUPPORT, $created->wellbeing_status);
    }

    public function test_tc_followup_002_counsellor_filters_searches_and_edits_followup(): void
    {
        $counsellor = $this->counsellor();
        $followUp = $this->createFollowUp([
            'wellbeing_status' => CounsellingFollowUp::WELLBEING_IMPROVING,
            'follow_up_outcome' => 'DUSK-EDIT-BEFORE',
            'feedback_message' => 'DUSK-KEEP-FEEDBACK',
            'recommendations' => 'DUSK-KEEP-REC',
            'is_shared' => true,
            'shared_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($counsellor, $followUp) {
            $browser->loginAs($counsellor)
                ->visit('/counsellor/follow-ups')
                ->waitForText('Wellbeing Follow-Ups')
                ->click("a[href*='status=improving']")
                ->waitUntil("window.location.search.includes('status=improving')")
                ->assertSee('DUSK-EDIT-BEFORE')
                ->type('input[name="search"]', 'DUSK-EDIT-BEFORE')
                ->press('Search')
                ->waitUntil("window.location.search.includes('search=DUSK-EDIT-BEFORE')")
                ->assertSee('DUSK-EDIT-BEFORE')
                ->click("a[href\$='/counsellor/follow-ups/{$followUp->id}/edit']")
                ->waitForText('Update Follow-Up Record')
                ->select('#wellbeing_status', 'stable')
                ->clear('#follow_up_outcome')
                ->type('#follow_up_outcome', 'DUSK-EDIT-AFTER')
                ->press('Update Follow-Up Record')
                ->waitForText('Follow-up monitoring record updated.')
                ->assertSee('DUSK-EDIT-AFTER');
        });

        $fresh = $followUp->fresh();
        $this->assertSame(CounsellingFollowUp::WELLBEING_STABLE, $fresh->wellbeing_status);
        $this->assertSame('DUSK-EDIT-AFTER', $fresh->follow_up_outcome);
        $this->assertSame('DUSK-KEEP-FEEDBACK', $fresh->feedback_message);
        $this->assertSame('DUSK-KEEP-REC', $fresh->recommendations);
        $this->assertTrue((bool) $fresh->is_shared);
    }

    public function test_tc_followup_003_counsellor_deletes_followup(): void
    {
        $counsellor = $this->counsellor();
        $followUp = $this->createFollowUp([
            'follow_up_outcome' => 'DUSK-DELETE-ME-003',
        ]);

        $this->browse(function (Browser $browser) use ($counsellor, $followUp) {
            $browser->loginAs($counsellor)
                ->visit('/counsellor/follow-ups')
                ->waitForText('DUSK-DELETE-ME-003');

            $this->clickAndAcceptConfirm($browser, "form[action\$='/counsellor/follow-ups/{$followUp->id}'] button[type='submit']");

            $browser->waitForText('Follow-up record removed.')
                ->assertDontSee('DUSK-DELETE-ME-003');
        });

        $this->assertNull(CounsellingFollowUp::find($followUp->id));
    }

    public function test_tc_followup_004_followup_validation_rejects_invalid_dates(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellor();

        $this->browse(function (Browser $browser) use ($counsellor, $student) {
            $browser->loginAs($counsellor)
                ->visit('/counsellor/follow-ups/create')
                ->waitForText('Log Student Wellbeing Follow-Up')
                ->select('#student_id', (string) $student->id)
                ->select('#wellbeing_status', 'stable');

            $this->setDateInput($browser, '#follow_up_date', '2026-12-20');
            $this->setDateInput($browser, '#next_follow_up_at', '2026-12-10');

            $browser->type('#follow_up_outcome', 'DUSK-INVALID-DATE-004')
                ->press('Save Follow-Up Record')
                ->waitForText('Please fix the following errors:')
                ->assertSee('after or equal to follow up date');
        });

        $this->assertNull(CounsellingFollowUp::where('follow_up_outcome', 'DUSK-INVALID-DATE-004')->first());
    }

    public function test_tc_sharing_001_counsellor_saves_private_draft_feedback(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellor();
        $followUp = $this->createFollowUp([
            'follow_up_outcome' => 'DUSK-DRAFT-INTERNAL-001',
            'is_shared' => false,
        ]);

        $this->browse(function (Browser $browser) use ($counsellor, $student, $followUp) {
            $browser->loginAs($counsellor)
                ->visit("/counsellor/follow-ups/{$followUp->id}/feedback")
                ->waitForText('Feedback & Recommendations')
                ->type('#feedback_message', 'DUSK-PRIVATE-DRAFT-MSG-001')
                ->type('#recommendations', 'DUSK-PRIVATE-DRAFT-REC-001')
                ->press('Save as Private Draft')
                ->waitForText('Feedback draft saved privately.')
                ->visit('/counsellor/follow-ups')
                ->waitForText('Draft Saved');

            $browser->loginAs($student)
                ->visit('/student/feedback')
                ->waitForText('Counsellor Feedback & Guidance')
                ->assertDontSee('DUSK-PRIVATE-DRAFT-MSG-001')
                ->assertDontSee('DUSK-DRAFT-INTERNAL-001');
        });

        $this->assertFalse((bool) $followUp->fresh()->is_shared);
    }

    public function test_tc_sharing_002_counsellor_shares_feedback_with_student(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellor();
        $followUp = $this->createFollowUp([
            'follow_up_outcome' => 'DUSK-INTERNAL-SECRET-002',
            'is_shared' => false,
        ]);

        $this->browse(function (Browser $browser) use ($counsellor, $student, $followUp) {
            $browser->loginAs($counsellor)
                ->visit("/counsellor/follow-ups/{$followUp->id}/feedback")
                ->waitForText('Feedback & Recommendations')
                ->type('#feedback_message', 'DUSK-SHARED-FEEDBACK-002')
                ->type('#recommendations', 'DUSK-SHARED-REC-002');

            $this->setDateInput($browser, '#next_follow_up_at', now()->addDays(7)->toDateString());

            $browser->press('Save & Share with Student')
                ->waitForText('Feedback and recommendations shared!')
                ->assertSee('Shared')
                ->assertSee('Pending');

            $browser->loginAs($student)
                ->visit('/student/feedback')
                ->waitForText('DUSK-SHARED-FEEDBACK-002')
                ->assertDontSee('DUSK-INTERNAL-SECRET-002')
                ->visit("/student/feedback/{$followUp->id}")
                ->waitForText('DUSK-SHARED-REC-002')
                ->assertDontSee('DUSK-INTERNAL-SECRET-002');
        });

        $this->assertTrue((bool) $followUp->fresh()->is_shared);
        $this->assertNotNull($followUp->fresh()->shared_at);
    }

    public function test_tc_sharing_003_counsellor_reverts_shared_feedback_to_draft(): void
    {
        $student = $this->student();
        $counsellor = $this->counsellor();
        $followUp = $this->createFollowUp([
            'feedback_message' => 'DUSK-UNSHARE-MSG-003',
            'recommendations' => 'DUSK-UNSHARE-REC-003',
            'is_shared' => true,
            'shared_at' => now(),
            'student_reviewed_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($counsellor, $student, $followUp) {
            $browser->loginAs($counsellor)
                ->visit("/counsellor/follow-ups/{$followUp->id}/feedback")
                ->waitForText('Feedback & Recommendations')
                ->press('Revert to Draft (Unshare)')
                ->acceptDialog()
                ->waitForText('Feedback reverted to private draft.')
                ->assertSee('Draft Saved');

            $browser->loginAs($student)
                ->visit('/student/feedback')
                ->waitForText('Counsellor Feedback & Guidance')
                ->assertDontSee('DUSK-UNSHARE-MSG-003');
        });

        $fresh = $followUp->fresh();
        $this->assertFalse((bool) $fresh->is_shared);
        $this->assertNull($fresh->student_reviewed_at);
    }

    public function test_tc_sharing_004_share_validation_blocks_incomplete_feedback(): void
    {
        $counsellor = $this->counsellor();
        $followUp = $this->createFollowUp([
            'follow_up_date' => '2026-12-20',
            'next_follow_up_at' => null,
            'is_shared' => false,
        ]);

        $this->browse(function (Browser $browser) use ($counsellor, $followUp) {
            $browser->loginAs($counsellor)
                ->visit("/counsellor/follow-ups/{$followUp->id}/feedback")
                ->waitForText('Feedback & Recommendations')
                ->clear('#feedback_message')
                ->clear('#recommendations')
                ->press('Save & Share with Student')
                ->waitForText('Please check the fields below before sharing:')
                ->assertSee('feedback message field is required')
                ->assertSee('recommendations field is required')
                ->type('#feedback_message', 'DUSK-VALID-MSG-004')
                ->type('#recommendations', 'DUSK-VALID-REC-004');

            $this->setDateInput($browser, '#next_follow_up_at', '2026-12-10');

            $browser->press('Save & Share with Student')
                ->waitForText('Suggested check-in date cannot be earlier than the follow-up date');
        });

        $this->assertFalse((bool) $followUp->fresh()->is_shared);
    }
}