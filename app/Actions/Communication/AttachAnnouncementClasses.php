<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\Announcement;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AttachAnnouncementClasses
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Announcement $announcement, array $schoolClassIds, User $actor): Announcement
    {
        return DB::transaction(function () use ($announcement, $schoolClassIds, $actor): Announcement {
            $aviso = Announcement::query()
                ->whereKey($announcement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $ids = array_values(array_unique(array_map('intval', $schoolClassIds)));

            if ($ids === []) {
                return $aviso;
            }

            $existentes = SchoolClass::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->count();

            if ($existentes !== count($ids)) {
                abort(409, 'Uma ou mais turmas indicadas nao existem.');
            }

            $aviso->schoolClasses()->syncWithoutDetaching($ids);

            $this->recordAudit->execute('aviso.turmas_anexadas', $aviso, [], [
                'announcement_id' => $aviso->getKey(),
                'school_class_ids' => $ids,
            ], $actor);

            return $aviso;
        }, 3);
    }
}
