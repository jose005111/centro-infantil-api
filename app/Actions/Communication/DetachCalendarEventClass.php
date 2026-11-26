<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\CalendarEvent;
use App\Models\CalendarEventSchoolClass;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DetachCalendarEventClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(CalendarEvent $calendarEvent, SchoolClass $schoolClass, User $actor): void
    {
        DB::transaction(function () use ($calendarEvent, $schoolClass, $actor): void {
            $actividade = CalendarEvent::query()
                ->whereKey($calendarEvent->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $associacao = CalendarEventSchoolClass::query()
                ->where('calendar_event_id', $actividade->getKey())
                ->where('school_class_id', $schoolClass->getKey())
                ->lockForUpdate()
                ->first();

            if ($associacao === null) {
                abort(409, 'A turma nao esta associada a actividade.');
            }

            $associacao->delete();

            $this->recordAudit->execute('actividade.turma_desanexada', $actividade, [
                'calendar_event_id' => $actividade->getKey(),
                'school_class_id' => $schoolClass->getKey(),
            ], [], $actor);
        }, 3);
    }
}
