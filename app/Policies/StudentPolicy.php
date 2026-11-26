<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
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

    public function view(User $user, Student $student): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($this->isScopedReader($user)) {
            return Student::query()->visibleTo($user)->whereKey($student->getKey())->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->isManager($user);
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
