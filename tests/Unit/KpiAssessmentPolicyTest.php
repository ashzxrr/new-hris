<?php

namespace Tests\Unit;

use App\Services\Kpi\KpiAssessmentPolicy;
use PHPUnit\Framework\TestCase;

class KpiAssessmentPolicyTest extends TestCase
{
    public function test_only_open_periods_allow_editing_draft_or_returned_assessments(): void
    {
        $this->assertTrue(KpiAssessmentPolicy::canEditInPeriod('open', null));
        $this->assertTrue(KpiAssessmentPolicy::canEditInPeriod('open', 'draft'));
        $this->assertTrue(KpiAssessmentPolicy::canEditInPeriod('open', 'returned'));
        $this->assertFalse(KpiAssessmentPolicy::canEditInPeriod('closed', 'draft'));
        $this->assertFalse(KpiAssessmentPolicy::canEditInPeriod('closed', 'returned'));
        $this->assertFalse(KpiAssessmentPolicy::canEditInPeriod('open', 'submitted'));
        $this->assertFalse(KpiAssessmentPolicy::canEditInPeriod('open', 'final'));
    }

    public function test_return_for_revision_requires_open_period_and_submitted_assessment(): void
    {
        $this->assertTrue(KpiAssessmentPolicy::canReturnForRevision('open', 'submitted'));
        $this->assertFalse(KpiAssessmentPolicy::canReturnForRevision('closed', 'submitted'));
        $this->assertFalse(KpiAssessmentPolicy::canReturnForRevision('open', 'draft'));
        $this->assertFalse(KpiAssessmentPolicy::canReturnForRevision('open', 'final'));
    }
}
