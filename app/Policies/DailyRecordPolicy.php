<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\DailyRecord;
use App\Models\User;

class DailyRecordPolicy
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

    public function view(User $user, DailyRecord $dailyRecord): bool
    {
        return DailyRecord::query()
            ->visibleTo($user)
            ->whereKey($dailyRecord->getKey())
            ->exists();
    }

    public function create(User $user): bool
    {
        return $this->isEditor($user);
    }

    public function update(User $user, DailyRecord $dailyRecord): bool
    {
        return $this->isEditor($user);
    }

    private function isEditor(User $user): bool
    {
        return in_array($user->perfil, [
            UserProfile::Gestor,
            UserProfile::Secretaria,
            UserProfile::Cuidadora,
        ], true);
    }
}
