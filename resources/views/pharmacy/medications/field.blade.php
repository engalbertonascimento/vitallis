@php
    if(isset($sectionPrefix)) { $pieces=explode('[',$name,2); $name='sections['.$sectionPrefix.']['.$pieces[0].']'.(isset($pieces[1])?'['.$pieces[1]:''); }
    $type=$type??'text';$required=$required??false;$choices=$choices??[];$value=$value??null;
    $fieldClass='mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
    $selected=array_map('strval',(array)$value);
    $display=$value;
    if($type==='catalog'||$type==='multi'){
        $names=[];foreach($choices as $choice)if(in_array((string)$choice->id,$selected,true))$names[]=$choice->name.($choice->code?' · '.$choice->code:'').($choice->status!=='active'?' (não ativo)':'');
        $display=implode('; ',$names);
        if(!$display && array_filter($selected,fn($v)=>$v!==''))$display='Referência não disponível';
    }elseif($type==='select')$display=$value===null||$value===''?null:($choices[$value]??$value);
@endphp
<div class="block min-w-0 text-sm font-medium text-slate-700 {{ $wide??'' }}">
    @if(!$editable)
        <div>{{ $label }}</div>
        <div class="mt-1 min-h-9 whitespace-pre-wrap break-words rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-normal text-slate-700">{{ $display===null||$display===''?'Não informado':$display }}</div>
    @elseif($type==='catalog'||$type==='multi')
        <div data-med-search data-label="{{ $label }}">
            <label class="block">{{ $label }} @if($required)*@endif
                <select name="{{ $name }}{{ $type==='multi'?'[]':'' }}" @if($type==='multi') multiple size="4" @endif @required($required) class="{{ $fieldClass }}">
                    @if($type!=='multi')<option value="">Selecione</option>@endif
                    @foreach($choices as $choice)
                        <?php $chosen=in_array((string)$choice->id,$selected,true); ?>
                        @if($choice->status==='active'||$chosen)
                            <option value="{{ $choice->id }}" @selected($chosen)>{{ $choice->name }}{{ $choice->code?' · '.$choice->code:'' }}{{ $choice->status!=='active'?' (não ativo)':'' }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
        </div>
    @else
        <label class="block">{{ $label }} @if($required)*@endif
            @if($type==='select')
                <select name="{{ $name }}" @required($required) class="{{ $fieldClass }}" @if(isset($conditional)) data-med-toggle="{{ $conditional }}" @endif><option value="">Selecione</option>@foreach($choices as $k=>$v)<option value="{{ $k }}" @selected($value!==null&&(string)$value===(string)$k)>{{ $v }}</option>@endforeach</select>
            @elseif($type==='textarea')
                <textarea name="{{ $name }}" rows="3" maxlength="{{ $max??3000 }}" @required($required) placeholder="{{ $placeholder??'Informe '.$label }}" class="{{ $fieldClass }}">{{ $value }}</textarea>
            @else
                <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @required($required) @if($type==='number') step="{{ $step??'0.000001' }}" @if(isset($min)) min="{{ $min }}" @endif @else maxlength="{{ $max??180 }}" @endif placeholder="{{ $placeholder??'Informe '.$label }}" class="{{ $fieldClass }}">
            @endif
        </label>
    @endif
</div>
