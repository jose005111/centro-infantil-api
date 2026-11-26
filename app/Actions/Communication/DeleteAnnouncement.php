<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteAnnouncement
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Announcement $announcement, User $actor): void
    {
        DB::transaction(function () use ($announcement, $actor): void {
            $aviso = Announcement::query()
                ->whereKey($announcement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->recordAudit->execute('aviso.removido', $aviso, [
                'id' => $aviso->getKey(),
                'created_by' => $aviso->created_by,
                'titulo' => $aviso->titulo,
                'para_todos' => $aviso->para_todos,
                'publicado_em' => $aviso->publicado_em,
                'expira_em' => $aviso->expira_em,
            ], [], $actor);

            $aviso->delete();
        }, 3);
    }
}
