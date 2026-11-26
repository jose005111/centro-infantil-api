<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\GradingScaleLevel;
use App\Models\User;

class GradingScaleLevelPolicy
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

    public function view(User $user, GradingScaleLevel $gradingScaleLevel): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, GradingScaleLevel $gradingScaleLevel): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, GradingScaleLevel $gradingScaleLevel): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }
}
