@php $canReviewMedication=\App\Services\PharmacyMedication::canValidate($u); @endphp
<section class="op-card op-review-list" aria-label="Validação de medicamentos">
    <div class="flex items-start justify-between gap-3 mb-3">
        <div>
            <h2 class="font-semibold">{{ match($reviewTab){'pending'=>'Medicamentos aguardando validação','returned'=>'Medicamentos devolvidos para correção',default=>'Histórico de validações de medicamentos'} }}</h2>
            <p class="text-xs text-slate-500 mt-1">Catálogo da rede {{ $c->network_name }}</p>
        </div>
        <span class="rounded-full px-2.5 py-1 text-xs font-medium bg-slate-100 text-slate-700">{{ $medQueue->total() }} registro(s)</span>
    </div>
    @if(!$canReviewMedication)
        <p class="mb-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Consulta da fila disponível. Para validar, são necessárias as permissões técnicas e o CRF ativo.</p>
    @endif
    <div class="op-review-body" tabindex="0" aria-label="Lista de medicamentos">
        <table>
            <thead class="sticky top-0"><tr>
                <th>Medicamento</th><th>{{ $reviewTab==='pending'?'Enviado por':'Responsável' }}</th>
                <th>Unidade de origem</th><th>Data</th><th>Situação</th>
                @if($reviewTab!=='pending')<th>Motivo</th>@endif
                <th>Acesso</th>
            </tr></thead>
            <tbody>
            @forelse($medQueue as $medication)
                @php
                    $decision=\App\Services\PharmacyMedication::decode($medication->decision);
                    $approved=$reviewTab==='history'&&($decision['status']??null)==='active';
                @endphp
                <tr>
                    <td><div class="font-medium text-slate-900">{{ $medication->name }}</div><div class="text-xs text-slate-500">{{ $medication->code }}</div></td>
                    <td>{{ $medication->actor??'—' }}</td><td>{{ $medication->origin??'—' }}</td>
                    <td>{{ $medication->event_at?\Illuminate\Support\Carbon::parse($medication->event_at)->format('d/m/Y H:i'):'—' }}</td>
                    <td><span class="inline-block rounded-full px-2 py-1 text-xs {{ $approved?'bg-emerald-50 text-emerald-800':'bg-amber-50 text-amber-800' }}">{{ $reviewTab==='pending'?'Aguardando validação':($approved?'Validado':'Devolvido') }}</span></td>
                    @if($reviewTab!=='pending')<td class="max-w-[240px] break-words">{{ $decision['reason']??'—' }}</td>@endif
                    <td><a class="{{ $reviewTab==='pending'?'op-primary':'op-action' }}" href="{{ route('pharmacy.medications.show',['medication'=>$medication->id,'from'=>'approvals']) }}">{{ $reviewTab==='pending'&&$canReviewMedication?'Analisar':'Ver cadastro' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $reviewTab==='pending'?6:7 }}" class="text-center text-slate-500 py-6">{{ match($reviewTab){'pending'=>'Nenhum medicamento aguardando validação.','returned'=>'Nenhum medicamento devolvido aguardando correção.',default=>'Nenhuma decisão de validação registrada.'} }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('pharmacy.operations.approval-pager',['page'=>$medQueue->appends(['review_kind'=>'medications'])])
</section>
