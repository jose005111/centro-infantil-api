<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\CalendarEvent;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AttachCalendarEventClasses
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(CalendarEvent $calendarEvent, array $schoolClassIds, User $actor): CalendarEvent
    {
        return DB::transaction(function () use ($calendarEvent, $schoolClassIds, $actor): CalendarEvent {
            $actividade = CalendarEvent::query()
                ->whereKey($calendarEvent->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $ids = array_values(array_unique(array_map('intval', $schoolClassIds)));

            if ($ids === []) {
                return $actividade;
            }

            $existentes = SchoolClass::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->count();

            if ($existentes !== count($ids)) {
                abort(409, 'Uma ou mais turmas indicadas nao existem.');
            }

            $actividade->schoolClasses()->syncWithoutDetaching($ids);

            $this->recordAudit->execute('actividade.turmas_anexadas', $actividade, [], [
                'calendar_event_id' => $actividade->getKey(),
                'school_class_ids' => $ids,
            ], $actor);

            return $actividade;
        }, 3);
    }
}
