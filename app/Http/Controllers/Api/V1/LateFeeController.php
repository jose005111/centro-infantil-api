<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\ApplyLateFees;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\ApplyLateFeesRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LateFeeController extends Controller
{
    public function __construct(private readonly ApplyLateFees $applyLateFees) {}

    public function apply(ApplyLateFeesRequest $request): JsonResponse
    {
        $resultado = $this->applyLateFees->execute(
            $request->integer('academic_year_id') ?: null,
            $this->currentUser($request)
        );

        return response()->json(['message' => 'Multas processadas.', 'dados' => $resultado]);
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401, 'Nao autenticado.');
        }

        return $user;
    }
}
