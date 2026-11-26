<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\EnrollmentClassHistory;
use App\Models\User;

class EnrollmentClassHistoryPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->perfil, [
            UserProfile::Gestor,
            UserProfile::Secretaria,
            UserProfile::Cuidadora,
            UserProfile::Encarregado,
        ], true);
    }

    public function view(User $user, EnrollmentClassHistory $enrollmentClassHistory): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($this->isScopedReader($user)) {
            return EnrollmentClassHistory::query()
                ->visibleTo($user)
                ->whereKey($enrollmentClassHistory->getKey())
                ->exists();
        }

        return false;
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }

    private function isScopedReader(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Cuidadora, UserProfile::Encarregado], true);
    }
}
