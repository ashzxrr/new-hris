<?php

namespace App\Services\Kpi;

final class KpiAssessmentPolicy
{
    public static function canEditInPeriod(string $periodStatus, ?string $assessmentStatus): bool
    {
        return $periodStatus === 'open'
            && ($assessmentStatus === null || in_array($assessmentStatus, ['draft', 'returned'], true));
    }

    public static function canReturnForRevision(string $periodStatus, string $assessmentStatus): bool
    {
        return $periodStatus === 'open' && $assessmentStatus === 'submitted';
    }
}
