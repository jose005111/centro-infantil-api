<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Recibo {{ $receipt->numero }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 12px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #999; padding: 5px; text-align: left; }
        th { background: #eee; width: 35%; }
        .header { border-bottom: 2px solid #333; margin-bottom: 14px; padding-bottom: 8px; }
        .total { text-align: right; font-weight: bold; font-size: 12px; }
        .small { font-size: 9px; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $instituicao?->nome ?: config('app.name') }}</strong><br>
        <span class="small">{{ $instituicao?->morada ?: '-' }} | {{ $instituicao?->telefone ?: '-' }}</span><br>
        <span class="small">NIF: {{ $instituicao?->nif ?: '-' }}</span>
    </div>

    <h1>Recibo {{ $receipt->numero }}</h1>

    <table>
        <tr><th>Data de emissao</th><td>{{ $receipt->emitido_em->format('d/m/Y H:i') }}</td></tr>
        <tr><th>Data de pagamento</th><td>{{ $receipt->payment->data_pagamento->format('d/m/Y') }}</td></tr>
        <tr><th>Pagador</th><td>{{ $receipt->payment->guardian?->nome_completo ?: '-' }}</td></tr>
        <tr><th>Metodo</th><td>{{ $receipt->payment->metodo->label() }}</td></tr>
        <tr><th>Referencia</th><td>{{ $receipt->payment->referencia ?: '-' }}</td></tr>
        <tr><th>Estado</th><td>{{ $receipt->payment->estado->label() }}</td></tr>
    </table>

    <table>
        <thead><tr><th>Factura</th><th>Descricao</th><th>Valor</th></tr></thead>
        <tbody>
        @forelse ($receipt->payment->allocations as $allocation)
            <tr>
                <td>{{ $allocation->invoice?->numero ?: '-' }}</td>
                <td>Factura {{ $allocation->invoice?->numero ?: '-' }}</td>
                <td>{{ \App\Actions\Finance\MoneyCalculator::format((string) $allocation->valor) }}</td>
            </tr>
        @empty
            <tr><td colspan="3">Sem alocacoes.</td></tr>
        @endforelse
        </tbody>
    </table>

    <p class="total">Total: {{ \App\Actions\Finance\MoneyCalculator::format((string) $receipt->payment->valor) }}</p>
    <p class="small">Emitido em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
