<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\AcademicRecord;
use App\Models\User;

class AcademicRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->perfil, [
            UserProfile::Gestor,
            UserProfile::Secretaria,
            UserProfile::Encarregado,
        ], true);
    }

    public function view(User $user, AcademicRecord $academicRecord): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return AcademicRecord::query()
                ->visibleTo($user)
                ->whereKey($academicRecord->getKey())
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, AcademicRecord $academicRecord): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}
