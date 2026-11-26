<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\EvaluationPeriod;
use App\Models\User;

class EvaluationPeriodPolicy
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

    public function view(User $user, EvaluationPeriod $evaluationPeriod): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, EvaluationPeriod $evaluationPeriod): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, EvaluationPeriod $evaluationPeriod): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }
}
