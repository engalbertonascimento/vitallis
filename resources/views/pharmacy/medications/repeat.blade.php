@php
    $repeatKey=$repeatKey??'items';
    $source=$tab==='composicao'?($options['principios-ativos']??[]):($tab==='fabricantes'?($options['fabricantes']??[]):($options['medicamentos']??[]));
    $idKey=$tab==='associados'?'related_medication_id':'reference_id';
@endphp
<div class="space-y-3" data-med-repeat>
    <div data-med-rows class="space-y-2" style="max-height:420px; overflow-y:auto; padding:2px">
        @foreach($items as $i=>$item)
            @include('pharmacy.medications.row',['i'=>$i,'item'=>$item,'source'=>$source,'repeatKey'=>$repeatKey,'idKey'=>$idKey])
        @endforeach
    </div>
    @if($editable)
        <template data-med-template>@include('pharmacy.medications.row',['i'=>'__ROW__','item'=>[],'source'=>$source,'repeatKey'=>$repeatKey,'idKey'=>$idKey])</template>
        <button type="button" data-med-add class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800">+ Adicionar {{ $tab==='composicao'?'princípio ativo':($tab==='fabricantes'?'fabricante':'produto associado') }}</button>
    @elseif(!$items)<p class="text-sm text-slate-500">Nenhum registro informado.</p>@endif
</div>
