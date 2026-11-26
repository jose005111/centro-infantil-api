<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\InstitutionSetting;
use App\Models\User;

class InstitutionSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function view(User $user, InstitutionSetting $institutionSetting): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InstitutionSetting $institutionSetting): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, InstitutionSetting $institutionSetting): bool
    {
        return false;
    }

    public function restore(User $user, InstitutionSetting $institutionSetting): bool
    {
        return false;
    }

    public function forceDelete(User $user, InstitutionSetting $institutionSetting): bool
    {
        return false;
    }
}
