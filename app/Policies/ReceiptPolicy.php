<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    public function view(User $user, Receipt $receipt): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return Receipt::query()->visibleTo($user)->whereKey($receipt->getKey())->exists();
        }

        return false;
    }

    public function download(User $user, Receipt $receipt): bool
    {
        return $this->view($user, $receipt);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}
