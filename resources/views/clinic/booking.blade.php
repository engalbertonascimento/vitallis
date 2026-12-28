@if($origin)
<input type="hidden" name="return_from" value="{{ $origin->id }}">
<div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm">
<strong>Retorno de {{ $origin->name }} · Paciente nº {{ $origin->patient_id }}</strong>
<p>Consulta anterior com {{ $origin->professional }}. Data sugerida em {{ \App\Services\ClinicAgenda::suggested($origin)->format('d/m/Y') }}. Confira a grade e escolha um horário disponível.</p>
</div>
@elseif($unit->settings?->accepts_walk_ins)
<label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-4 text-sm">
<input type="checkbox" name="walk_in" value="1" @checked(old('walk_in',request('walk_in'))==='1')>
<span>Demanda espontânea · Use uma vaga de hoje e registre a chegada na agenda após salvar.</span>
</label>
@endif
