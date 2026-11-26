<?php

namespace App\Actions\Finance;

use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\LateFeeRule;

final class ResolveLateFeeRule
{
    public function execute(AcademicYear $academicYear, ?GradeLevel $gradeLevel): ?LateFeeRule
    {
        if ($gradeLevel !== null) {
            $rule = LateFeeRule::query()
                ->where('academic_year_id', $academicYear->getKey())
                ->where('grade_level_id', $gradeLevel->getKey())
                ->where('activo', true)
                ->first();

            if ($rule !== null) {
                return $rule;
            }
        }

        return LateFeeRule::query()
            ->where('academic_year_id', $academicYear->getKey())
            ->whereNull('grade_level_id')
            ->where('activo', true)
            ->first();
    }
}
