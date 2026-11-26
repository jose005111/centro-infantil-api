<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteCalendarEvent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(CalendarEvent $calendarEvent, User $actor): void
    {
        DB::transaction(function () use ($calendarEvent, $actor): void {
            $actividade = CalendarEvent::query()
                ->whereKey($calendarEvent->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->recordAudit->execute('actividade.removida', $actividade, [
                'id' => $actividade->getKey(),
                'created_by' => $actividade->created_by,
                'titulo' => $actividade->titulo,
                'inicio_em' => $actividade->inicio_em,
                'fim_em' => $actividade->fim_em,
                'local' => $actividade->local,
                'para_todos' => $actividade->para_todos,
                'publicado_em' => $actividade->publicado_em,
            ], [], $actor);

            $actividade->delete();
        }, 3);
    }
}
