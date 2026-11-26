<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReceiptResource;
use App\Models\InstitutionSetting;
use App\Models\Receipt;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReceiptController extends Controller
{
    public function show(Request $request, Receipt $receipt): ReceiptResource
    {
        $receipt = $this->findVisible($request, $receipt);
        $this->authorize('view', $receipt);

        return new ReceiptResource($receipt);
    }

    public function pdf(Request $request, Receipt $receipt): Response
    {
        $receipt = $this->findVisible($request, $receipt);
        $this->authorize('download', $receipt);

        $pdf = Pdf::loadView('pdf.receipt', [
            'receipt' => $receipt,
            'instituicao' => InstitutionSetting::query()->first(),
        ])->setPaper('a6', 'portrait');

        $numero = str_replace(['/', '\\'], '-', $receipt->numero);

        return $pdf->download('recibo-'.$numero.'.pdf');
    }

    private function findVisible(Request $request, Receipt $receipt): Receipt
    {
        return Receipt::query()
            ->visibleTo($this->currentUser($request))
            ->with(['payment.guardian', 'payment.allocations.invoice'])
            ->whereKey($receipt->getKey())
            ->firstOrFail();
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
