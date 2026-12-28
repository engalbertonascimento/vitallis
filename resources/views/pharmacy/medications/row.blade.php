<div data-med-row class="grid grid-cols-1 items-end gap-3 rounded-lg border border-slate-200 bg-slate-50/50 p-3 md:grid-cols-4">
    @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.']['.$idKey.']','label'=>$tab==='composicao'?'Princípio ativo':($tab==='fabricantes'?'Fabricante':'Medicamento associado'),'type'=>'catalog','choices'=>$source,'value'=>$item[$idKey]??null])
    @if($tab==='composicao')
        @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.'][amount]','label'=>'Concentração declarada','type'=>'number','value'=>$item['amount']??null,'min'=>0])
        @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.'][measure_id]','label'=>'Unidade de concentração','type'=>'catalog','choices'=>$options['unidades-de-medida']??[],'value'=>$item['measure_id']??null])
    @elseif($tab==='fabricantes')
        @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.'][registration]','label'=>'Registro informado','value'=>$item['registration']??null,'max'=>80])
        @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.'][barcode]','label'=>'Código de barras','value'=>$item['barcode']??null,'max'=>30])
    @else
        @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.'][kind]','label'=>'Tipo de associação','type'=>'select','choices'=>['accessory'=>'Acessório / complemento','related'=>'Relacionado'],'value'=>$item['kind']??null])
        @include('pharmacy.medications.field',['name'=>$repeatKey.'['.$i.'][quantity]','label'=>'Quantidade','type'=>'number','value'=>$item['quantity']??null,'min'=>0])
    @endif
    @if($editable)<button type="button" data-med-remove class="justify-self-end rounded-lg border border-slate-200 px-3 py-2 text-sm text-red-700">Remover</button>@endif
</div>
