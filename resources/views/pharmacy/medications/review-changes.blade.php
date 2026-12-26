<section class="rounded-xl border border-slate-200 bg-white" aria-label="Alterações para análise">
    <div class="flex flex-wrap justify-between items-center gap-2 border-b px-4 py-3">
        <div><h2 class="text-sm font-semibold">Alterações para análise</h2><p class="text-xs text-slate-500">{{ $review['revision']?'Desde a última validação registrada':'Cadastro inicial — sem validação anterior registrada' }}</p></div>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs text-emerald-800">{{ count($review['sections']) }} aba(s) com alterações registradas</span>
    </div>
    <div class="max-h-[260px] overflow-auto">
        @forelse($review['sections'] as $key=>$changes)
            <details class="border-b border-slate-100" @if($loop->first) open @endif>
                <summary class="cursor-pointer px-4 py-2 font-medium text-sm">{{ $med::TABS[$key] }} · {{ count($changes) }} alteração(ões)</summary>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs text-slate-600"><tr><th class="px-4 py-2">Campo</th><th class="px-4 py-2">Antes</th><th class="px-4 py-2">Depois</th></tr></thead>
                        <tbody>@foreach($changes as $change)<tr class="border-t border-slate-100 align-top"><td class="px-4 py-2 font-medium">{{ $change['label'] }}</td><td class="px-4 py-2 whitespace-pre-wrap break-words text-slate-600">{{ \App\Services\PharmacyMedicationChanges::display($change['before'],$change['field'],$options) }}</td><td class="px-4 py-2 whitespace-pre-wrap break-words text-emerald-800">{{ \App\Services\PharmacyMedicationChanges::display($change['after'],$change['field'],$options) }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        @empty<p class="p-4 text-sm text-slate-500">Nenhuma diferença registrada nas abas autorizadas no histórico disponível. Confira os dados atuais antes de validar.</p>@endforelse
    </div>
</section>
