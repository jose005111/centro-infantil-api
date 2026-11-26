<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ResetUserPasswordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User && Gate::allows('resetPassword', $user);
    }

    public function rules(): array
    {
        return [];
    }
}
