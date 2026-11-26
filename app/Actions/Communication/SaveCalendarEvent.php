<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveCalendarEvent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, ?CalendarEvent $calendarEvent, User $actor): CalendarEvent
    {
        return DB::transaction(function () use ($data, $calendarEvent, $actor): CalendarEvent {
            $actividade = null;
            $anteriores = [];

            if ($calendarEvent !== null) {
                $actividade = CalendarEvent::query()
                    ->whereKey($calendarEvent->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $anteriores = $this->valoresAuditaveis($actividade);
            }

            $atributos = [
                'titulo' => (string) ($data['titulo'] ?? ($actividade !== null ? $actividade->titulo : '')),
                'para_todos' => (bool) ($data['para_todos'] ?? ($actividade !== null ? $actividade->para_todos : false)),
            ];

            foreach (['descricao', 'inicio_em', 'fim_em', 'local', 'publicado_em'] as $campo) {
                if (array_key_exists($campo, $data)) {
                    $atributos[$campo] = $data[$campo];
                } elseif ($actividade === null) {
                    $atributos[$campo] = null;
                }
            }

            if ($actividade === null) {
                $atributos['created_by'] = $actor->getKey();
                $actividade = CalendarEvent::query()->create($atributos);
            } else {
                $actividade->update($atributos);
            }

            $this->recordAudit->execute('actividade.guardada', $actividade, $anteriores, $this->valoresAuditaveis($actividade), $actor);

            return $actividade;
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    private function valoresAuditaveis(CalendarEvent $actividade): array
    {
        return [
            'id' => $actividade->getKey(),
            'created_by' => $actividade->created_by,
            'titulo' => $actividade->titulo,
            'inicio_em' => $actividade->inicio_em,
            'fim_em' => $actividade->fim_em,
            'local' => $actividade->local,
            'para_todos' => $actividade->para_todos,
            'publicado_em' => $actividade->publicado_em,
        ];
    }
}
