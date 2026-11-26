<?php

namespace App\Http\Resources;

use App\Models\DevelopmentAssessment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DevelopmentAssessment */
class DevelopmentAssessmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'development_area_id' => $this->development_area_id,
            'evaluation_period_id' => $this->evaluation_period_id,
            'grading_scale_id' => $this->grading_scale_id,
            'grading_scale_level_id' => $this->grading_scale_level_id,
            'valor' => $this->valor,
            'data_avaliacao' => $this->data_avaliacao->toDateString(),
            'observacao' => $this->observacao,
            'recorded_by' => $this->recorded_by,
            'matricula' => $this->whenLoaded('enrollment', fn () => new EnrollmentResource($this->enrollment)),
            'area_desenvolvimento' => $this->whenLoaded('developmentArea', fn () => new DevelopmentAreaResource($this->developmentArea)),
            'periodo_avaliacao' => $this->whenLoaded('evaluationPeriod', fn () => new EvaluationPeriodResource($this->evaluationPeriod)),
            'escala' => $this->whenLoaded('gradingScale', fn () => new GradingScaleResource($this->gradingScale)),
            'nivel_escala' => $this->whenLoaded('gradingScaleLevel', fn () => new GradingScaleLevelResource($this->gradingScaleLevel)),
            'registado_por' => $this->whenLoaded('recordedBy', fn () => $this->recordedBy?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
