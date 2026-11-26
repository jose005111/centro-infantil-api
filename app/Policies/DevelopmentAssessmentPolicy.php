<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\DevelopmentAssessment;
use App\Models\User;

class DevelopmentAssessmentPolicy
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

    public function view(User $user, DevelopmentAssessment $developmentAssessment): bool
    {
        return DevelopmentAssessment::query()
            ->visibleTo($user)
            ->whereKey($developmentAssessment->getKey())
            ->exists();
    }

    public function create(User $user): bool
    {
        return $this->isEditor($user);
    }

    public function update(User $user, DevelopmentAssessment $developmentAssessment): bool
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
