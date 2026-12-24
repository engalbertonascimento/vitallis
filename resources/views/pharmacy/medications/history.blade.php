<div class="space-y-2 p-4">
    <?php $eventLabels=['created'=>'Criado','updated'=>'Alterado','status_changed'=>'Situação alterada','stock_propose'=>'Proposta de estoque','stock_approve'=>'Parâmetros aprovados','stock_accept'=>'Proposta aprovada']; ?>
    @forelse($events as $event)
        <details class="rounded-lg border border-slate-200 bg-white"><summary class="cursor-pointer px-3 py-2 text-sm font-medium">{{ $eventLabels[$event->action]??$event->action }} · {{ $med::TABS[$event->section]??'Situação' }} · {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d/m/Y H:i') }} · {{ $event->actor_name }} · {{ $event->role_name }} · {{ $event->unit_name }}</summary>
            <div class="grid grid-cols-1 gap-3 border-t border-slate-200 p-3 md:grid-cols-2">
                @foreach(['before'=>'Antes','after'=>'Depois'] as $field=>$label)
                    <div><p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                        <pre class="mt-1 max-h-52 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-slate-50 p-2 text-xs">{{ $event->$field?json_encode(json_decode($event->$field,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE):'—' }}</pre>
                    </div>
                @endforeach
            </div>
        </details>
    @empty<p class="text-sm text-slate-500">Nenhuma alteração registrada.</p>@endforelse
    {{ $events->appends(['tab'=>'historico'])->links() }}
</div>
