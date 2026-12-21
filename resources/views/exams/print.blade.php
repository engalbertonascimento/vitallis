<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Solicitação de Exames #{{ $examRequest->id }}</title>

    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #111827;
            font-size: 12px;
            line-height: 1.5;
        }

        .toolbar {
            padding: 15px;
            background: #f1f5f9;
            text-align: center;
        }

        .toolbar button {
            border: none;
            border-radius: 6px;
            background: #047857;
            color: white;
            padding: 10px 24px;
            cursor: pointer;
        }

        .page {
            max-width: 210mm;
            margin: auto;
            padding: 20mm;
            background: white;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #111827;
            padding-bottom: 15px;
        }

        .header h1 {
            margin: 0;
            font-size: 20px;
        }

        .header h2 {
            margin: 6px 0;
            font-size: 15px;
        }

        .section {
            margin-top: 25px;
        }

        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }

        .patient {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .exam {
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
            break-inside: avoid;
        }

        .exam-name {
            font-size: 14px;
            font-weight: bold;
        }

        .signature {
            margin-top: 70px;
            text-align: center;
            break-inside: avoid;
        }

        .signature-line {
            width: 85mm;
            margin: 0 auto 8px;
            border-top: 1px solid #111827;
        }

        .footer {
            margin-top: 35px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            text-align: center;
            color: #64748b;
            font-size: 10px;
        }

        @media print {
            .toolbar { display: none; }
            .page {
                max-width: none;
                padding: 0;
            }
        }
    </style>
</head>

<body>

<div class="toolbar">
    <button onclick="window.print()">
        Imprimir / Salvar PDF
    </button>
</div>

<div class="page">

    <header class="header">
        <h1>{{ $examRequest->unit?->name ?? 'Unidade de Saúde' }}</h1>
        <h2>GUIA DE SOLICITAÇÃO DE EXAMES</h2>
        <p>Solicitação nº {{ $examRequest->id }}</p>
    </header>

    @php
        $patient = $examRequest->medicalEncounter?->patient;
    @endphp

    <section class="section">
        <div class="section-title">Identificação do paciente</div>

        <div class="patient">
            <div><strong>Paciente:</strong> {{ $patient?->name ?? 'Não informado' }}</div>
            <div><strong>CPF:</strong> {{ $patient?->cpf ?? 'Não informado' }}</div>
            <div><strong>CNS:</strong> {{ $patient?->cns ?? 'Não informado' }}</div>
            <div><strong>Data:</strong> {{ $examRequest->requested_at?->format('d/m/Y') }}</div>
        </div>
    </section>

    <section class="section">
        <div class="section-title">Exames solicitados</div>

        <p>
            <strong>Prioridade:</strong>
            {{ $examRequest->priority === 'urgent' ? 'URGENTE' : 'ROTINA' }}
        </p>

        @foreach($examRequest->items as $item)
            <div class="exam">
                <div class="exam-name">
                    {{ $loop->iteration }}. {{ $item->exam_name }}
                </div>

                @if($item->instructions)
                    <p>
                        <strong>Orientações:</strong>
                        {{ $item->instructions }}
                    </p>
                @endif
            </div>
        @endforeach
    </section>

    @if($examRequest->clinical_justification)
        <section class="section">
            <div class="section-title">Justificativa clínica</div>
            <p>{{ $examRequest->clinical_justification }}</p>
        </section>
    @endif

    <section class="signature">
        <div class="signature-line"></div>

        <strong>{{ $examRequest->professional?->name ?? 'Profissional solicitante' }}</strong>

        <div>Registro profissional: ____________________</div>
        <div>Assinatura e carimbo</div>
    </section>

    <footer class="footer">
        Documento gerado pelo Vitallis.
        Solicitação nº {{ $examRequest->id }}.
        Impressão destinada à assinatura pelo profissional habilitado.
    </footer>

</div>

</body>
</html>
