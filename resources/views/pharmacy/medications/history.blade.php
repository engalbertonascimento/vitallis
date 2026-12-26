<div class="space-y-2 p-4">
    <?php $eventLabels=['created'=>'Criado','updated'=>'Alterado','administrative_updated'=>'Atualização administrativa','revision_updated'=>'Revisão técnica (não publicada)','revision_cancelled'=>'Revisão cancelada','status_changed'=>'Situação alterada','stock_propose'=>'Proposta de estoque','stock_approve'=>'Parâmetros aprovados','stock_accept'=>'Proposta aprovada']; ?>
    @forelse($events as $event)
        <details class="rounded-lg border border-slate-200 bg-white"><summary class="cursor-pointer px-3 py-2 text-sm font-medium">{{ $eventLabels[$event->action]??'Evento registrado' }} · {{ $med::TABS[$event->section]??'Situação' }} · {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d/m/Y H:i') }} · {{ $event->actor_name }} · {{ $event->role_name }} · {{ $event->unit_name }}</summary>
            <div class="grid grid-cols-1 gap-3 border-t border-slate-200 p-3 md:grid-cols-2">
                @foreach(['before'=>'Antes','after'=>'Depois'] as $field=>$label)
                    <div><p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                        <pre class="mt-1 max-h-52 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-slate-50 p-2 text-xs font-sans">{{ \App\Services\PharmacyMedicationHistoryText::format($event->$field) }}</pre>
                    </div>
                @endforeach
            </div>
        </details>
    @empty<p class="text-sm text-slate-500">Nenhuma alteração registrada.</p>@endforelse
    @php
        $historyQuery=['tab'=>'historico'];
        if($fromApprovals??false)$historyQuery['from']='approvals';
        $events->appends($historyQuery);
    @endphp
    <nav class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600" aria-label="Paginação do histórico">
        <span>{{ $events->firstItem()??0 }}–{{ $events->lastItem()??0 }} de {{ $events->total() }} registros</span>
        <div class="flex items-center gap-2">
            @if($events->previousPageUrl())
                <a class="rounded-lg border border-slate-200 bg-white px-3 py-2" href="{{ $events->previousPageUrl() }}">Anterior</a>
            @endif
            <span>Página {{ $events->currentPage() }} de {{ $events->lastPage() }}</span>
            @if($events->nextPageUrl())
                <a class="rounded-lg border border-slate-200 bg-white px-3 py-2" href="{{ $events->nextPageUrl() }}">Próxima</a>
            @endif
        </div>
    </nav>
</div>
