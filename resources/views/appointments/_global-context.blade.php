<section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-label="Unidade da agenda">
    <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Contexto da consulta</h2>
            <p class="text-xs text-slate-500 mt-1">Selecione a rede e a unidade sem alterar seu contexto global.</p>
        </div>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800">Consulta administrativa</span>
    </div>
    <form method="GET" action="{{ route('appointments.index') }}" id="agenda-global-context" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:12px;align-items:end">
        <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Rede</span>
            <select name="network_id" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" required>
                <option value="">Selecione a rede</option>
                @foreach($agendaNetworks as $network)
                    <option value="{{ $network->id }}" @selected($agendaNetworkId===(int)$network->id)>{{ $network->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Unidade</span>
            <select name="unit_id" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Selecione a unidade</option>
                @foreach($agendaUnits as $unit)
                    <option value="{{ $unit->id }}" data-network="{{ $unit->network_id }}" @selected($agendaUnitId===(int)$unit->id)>{{ $unit->name }}{{ $unit->city?' · '.$unit->city:'' }}{{ $unit->state?' / '.$unit->state:'' }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800" style="max-width:180px;min-height:38px">Consultar agenda</button>
    </form>
    @if(!$context)
        <p class="mt-4 text-sm text-slate-500">Selecione uma rede e uma unidade para visualizar os agendamentos.</p>
    @else
        <p class="mt-4 text-xs text-slate-500">A consulta global é somente leitura. Para operar agendamentos ou grades, utilize um vínculo de trabalho autorizado.</p>
    @endif
</section>
<script>
(()=>{
    const form=document.getElementById('agenda-global-context');
    if(!form)return;
    const network=form.elements.network_id,unit=form.elements.unit_id;
    const options=[...unit.options].slice(1);
    function filter(){
        for(const o of options){
            const matches=o.dataset.network===network.value;
            o.hidden=!matches;o.disabled=!matches;
        }
        if(unit.selectedOptions[0]?.disabled)unit.value='';
        unit.disabled=!network.value;
    }
    network.addEventListener('change',()=>{unit.value='';filter();});
    filter();
})();
</script>
