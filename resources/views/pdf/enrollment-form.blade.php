<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Ficha de matricula</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 12px; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #999; padding: 5px; text-align: left; }
        th { background: #eee; }
        .header { border-bottom: 2px solid #333; margin-bottom: 14px; padding-bottom: 8px; }
        .small { font-size: 9px; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $institution?->nome ?: config('app.name') }}</strong><br>
        <span class="small">
            NIF: {{ $institution?->nif ?: '-' }} |
            Morada: {{ $institution?->morada ?: '-' }} |
            Telefone: {{ $institution?->telefone ?: '-' }}
        </span>
    </div>

    <h1>Ficha de matricula</h1>

    <h2>Dados da matricula</h2>
    <table>
        <tr><th>Numero</th><td>{{ $enrollment->numero_matricula }}</td><th>Data</th><td>{{ $enrollment->data_matricula?->format('d/m/Y') }}</td></tr>
        <tr><th>Tipo</th><td>{{ $enrollment->tipo?->value ?? $enrollment->tipo }}</td><th>Estado</th><td>{{ $enrollment->estado?->value ?? $enrollment->estado }}</td></tr>
        <tr><th>Ano lectivo</th><td>{{ $enrollment->academicYear?->nome ?: '-' }}</td><th>Turma</th><td>{{ $enrollment->schoolClass?->nome ?: '-' }}</td></tr>
        <tr><th>Turno</th><td>{{ $enrollment->schoolClass?->turno?->value ?? '-' }}</td><th>Sala</th><td>{{ $enrollment->schoolClass?->sala ?: '-' }}</td></tr>
    </table>

    <h2>Dados do aluno</h2>
    <table>
        <tr><th>Nome</th><td>{{ $enrollment->student?->nome_completo }}</td><th>Processo</th><td>{{ $enrollment->student?->numero_processo }}</td></tr>
        <tr><th>Nascimento</th><td>{{ $enrollment->student?->data_nascimento?->format('d/m/Y') }}</td><th>Genero</th><td>{{ $enrollment->student?->genero?->value ?? '-' }}</td></tr>
        <tr><th>Documento</th><td>{{ $enrollment->student?->numero_documento ?: '-' }}</td><th>Nacionalidade</th><td>{{ $enrollment->student?->nacionalidade ?: '-' }}</td></tr>
        <tr><th>Contacto de emergencia</th><td>{{ $enrollment->student?->contacto_emergencia_nome ?: '-' }}</td><th>Telefone</th><td>{{ $enrollment->student?->contacto_emergencia_telefone ?: '-' }}</td></tr>
    </table>

    <h2>Encarregados</h2>
    <table>
        <thead><tr><th>Nome</th><th>Parentesco</th><th>Telefone</th><th>Principal</th></tr></thead>
        <tbody>
        @forelse ($guardians as $link)
            <tr>
                <td>{{ $link->guardian?->nome_completo }}</td>
                <td>{{ $link->parentesco }}</td>
                <td>{{ $link->guardian?->telefone }}</td>
                <td>{{ $link->e_principal ? 'Sim' : 'Nao' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Sem encarregados associados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Historico de turma</h2>
    <table>
        <thead><tr><th>Turma</th><th>Inicio</th><th>Fim</th><th>Motivo</th></tr></thead>
        <tbody>
        @forelse ($history as $item)
            <tr>
                <td>{{ $item->schoolClass?->nome ?: '-' }}</td>
                <td>{{ $item->data_inicio?->format('d/m/Y') }}</td>
                <td>{{ $item->data_fim?->format('d/m/Y') ?: '-' }}</td>
                <td>{{ $item->motivo ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Sem historico de turma.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($enrollment->observacoes)
        <h2>Observacoes</h2>
        <p>{{ $enrollment->observacoes }}</p>
    @endif

    <p class="small">Emitido em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
