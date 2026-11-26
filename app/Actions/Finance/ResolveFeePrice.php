<?php

namespace App\Actions\Finance;

use App\Models\AcademicYear;
use App\Models\FeePrice;
use App\Models\FeeType;
use App\Models\GradeLevel;

final class ResolveFeePrice
{
    public function execute(FeeType $feeType, AcademicYear $academicYear, ?GradeLevel $gradeLevel): ?FeePrice
    {
        if ($gradeLevel !== null) {
            $price = FeePrice::query()
                ->where('fee_type_id', $feeType->getKey())
                ->where('academic_year_id', $academicYear->getKey())
                ->where('grade_level_id', $gradeLevel->getKey())
                ->first();

            if ($price !== null) {
                return $price;
            }
        }

        return FeePrice::query()
            ->where('fee_type_id', $feeType->getKey())
            ->where('academic_year_id', $academicYear->getKey())
            ->whereNull('grade_level_id')
            ->first();
    }
}
