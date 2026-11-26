<?php

namespace App\Actions\Communication;

use App\Actions\Audit\RecordAudit;
use App\Models\Announcement;
use App\Models\AnnouncementSchoolClass;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DetachAnnouncementClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Announcement $announcement, SchoolClass $schoolClass, User $actor): void
    {
        DB::transaction(function () use ($announcement, $schoolClass, $actor): void {
            $aviso = Announcement::query()
                ->whereKey($announcement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $associacao = AnnouncementSchoolClass::query()
                ->where('announcement_id', $aviso->getKey())
                ->where('school_class_id', $schoolClass->getKey())
                ->lockForUpdate()
                ->first();

            if ($associacao === null) {
                abort(409, 'A turma nao esta associada ao aviso.');
            }

            $associacao->delete();

            $this->recordAudit->execute('aviso.turma_desanexada', $aviso, [
                'announcement_id' => $aviso->getKey(),
                'school_class_id' => $schoolClass->getKey(),
            ], [], $actor);
        }, 3);
    }
}
