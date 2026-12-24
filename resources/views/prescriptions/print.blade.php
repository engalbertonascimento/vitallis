<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Receita Médica #{{ $prescription->id }}</title>

    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #111827;
            margin: 0;
            font-size: 12px;
            line-height: 1.5;
        }

        .toolbar {
            padding: 15px;
            background: #f1f5f9;
            text-align: center;
        }

        .toolbar button {
            padding: 10px 25px;
            background: #047857;
            color: white;
            border: none;
            border-radius: 6px;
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
            margin: 5px 0;
            font-size: 15px;
            font-weight: normal;
        }

        .section {
            margin-top: 25px;
        }

        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        .patient {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .medication {
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
            break-inside: avoid;
        }

        .medication-name {
            font-size: 14px;
            font-weight: bold;
        }

        .medication-details {
            margin-top: 8px;
        }

        .signature {
            margin-top: 65px;
            text-align: center;
            break-inside: avoid;
        }

        .signature-line {
            width: 85mm;
            border-top: 1px solid #111827;
            margin: 0 auto 8px;
        }

        .footer {
            margin-top: 35px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            font-size: 10px;
            color: #64748b;
            text-align: center;
        }

        @media print {
            .toolbar {
                display: none;
            }

            .page {
                padding: 0;
                max-width: none;
            }
        }
    </style>
</head>

<body>

<div class="toolbar">
    <button onclick="window.print()">
        Imprimir Receita
    </button>
</div>

<div class="page">

    <header class="header">
        <h1>{{ $prescription->unit?->name ?? 'Unidade de Saúde' }}</h1>

        <h2>RECEITUÁRIO MÉDICO SIMPLES</h2>

        <p>
            Prescrição nº {{ $prescription->id }}
        </p>
    </header>

    <section class="section">
        <div class="section-title">
            Identificação do paciente
        </div>

        @php
            $patient = $prescription->medicalEncounter?->patient;
        @endphp

        <div class="patient">
            <div>
                <strong>Paciente:</strong>
                {{ $patient?->name ?? 'Não informado' }}
            </div>

            <div>
                <strong>CPF:</strong>
                {{ $patient?->cpf ?? 'Não informado' }}
            </div>

            <div>
                <strong>CNS:</strong>
                {{ $patient?->cns ?? 'Não informado' }}
            </div>

            <div>
                <strong>Data:</strong>
                {{ $prescription->prescribed_at?->format('d/m/Y') }}
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-title">
            Prescrição
        </div>

        @foreach($prescription->items as $item)
            <div class="medication">

                <div class="medication-name">
                    {{ $loop->iteration }}.
                    {{ $item->medication_name }}
                    {{ $item->presentation }}
                </div>

                <div class="medication-details">
                    @if($item->pharmacy_medication_id && $item->authorized_quantity)
                        <strong>Total autorizado:</strong> {{ $item->authorized_quantity }} {{ $item->authorized_unit }}<br>
                    @endif
                    <strong>Dose:</strong> {{ $item->dose }}<br>
                    <strong>Via:</strong> {{ $item->route }}<br>
                    <strong>Frequência:</strong> {{ $item->frequency }}<br>
                    <strong>Duração:</strong>
                    {{ $item->duration ?: 'Conforme orientação médica' }}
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

    @if($prescription->general_instructions)
        <section class="section">
            <div class="section-title">
                Orientações gerais
            </div>

            <p>{{ $prescription->general_instructions }}</p>
        </section>
    @endif

    <section class="signature">
        <div class="signature-line"></div>

        <strong>
            {{ $prescription->professional?->name ?? 'Médico(a) responsável' }}
        </strong>

        <div>
            CRM/UF: ____________________
        </div>

        <div>
            Assinatura e carimbo
        </div>
    </section>

    <footer class="footer">
        Documento gerado pelo Vitallis.
        Prescrição nº {{ $prescription->id }}.
        Impressão destinada à assinatura pelo profissional habilitado.
    </footer>

</div>

</body>
</html>