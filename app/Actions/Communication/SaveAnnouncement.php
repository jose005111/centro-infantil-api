<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveAnnouncement
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, ?Announcement $announcement, User $actor): Announcement
    {
        return DB::transaction(function () use ($data, $announcement, $actor): Announcement {
            $aviso = null;
            $anteriores = [];

            if ($announcement !== null) {
                $aviso = Announcement::query()
                    ->whereKey($announcement->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $anteriores = $this->valoresAuditaveis($aviso);
            }

            $atributos = [
                'titulo' => (string) ($data['titulo'] ?? ($aviso !== null ? $aviso->titulo : '')),
                'conteudo' => (string) ($data['conteudo'] ?? ($aviso !== null ? $aviso->conteudo : '')),
                'para_todos' => (bool) ($data['para_todos'] ?? ($aviso !== null ? $aviso->para_todos : false)),
            ];

            foreach (['publicado_em', 'expira_em'] as $campo) {
                if (array_key_exists($campo, $data)) {
                    $atributos[$campo] = $data[$campo];
                } elseif ($aviso === null) {
                    $atributos[$campo] = null;
                }
            }

            if ($aviso === null) {
                $atributos['created_by'] = $actor->getKey();
                $aviso = Announcement::query()->create($atributos);
            } else {
                $aviso->update($atributos);
            }

            $this->recordAudit->execute('aviso.guardado', $aviso, $anteriores, $this->valoresAuditaveis($aviso), $actor);

            return $aviso;
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    private function valoresAuditaveis(Announcement $aviso): array
    {
        return [
            'id' => $aviso->getKey(),
            'created_by' => $aviso->created_by,
            'titulo' => $aviso->titulo,
            'para_todos' => $aviso->para_todos,
            'publicado_em' => $aviso->publicado_em,
            'expira_em' => $aviso->expira_em,
        ];
    }
}
