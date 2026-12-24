@php
    $readOnly = $readOnly ?? false;
    $currentForm = !$readOnly && old('_conditions_form') === $formKey && !$errors->has('version');
    $value = fn($key,$fallback=null) => $currentForm ? old($key,$item?->$key ?? $fallback) : ($item?->$key ?? $fallback);
@endphp
<input type="hidden" name="_conditions_form" value="{{ $formKey }}">
<div class="pc-fields">
    <label class="pc-wide">{{ $kind==='problem' ? 'Problema ou condição clínica' : 'Substância ou agente' }} *
        <input name="label" required maxlength="255" value="{{ $value('label') }}">
    </label>
    @if($kind==='problem')
        <label>CID-10 (opcional)
            <input name="code" maxlength="20" value="{{ $value('code') }}" placeholder="Código, quando aplicável">
        </label>
        <label>Situação *
            <select name="status" required>
                @foreach((['active'=>'Ativo','monitoring'=>'Em acompanhamento','resolved'=>'Resolvido'] + ($readOnly ? ['inactive'=>'Inativo'] : [])) as $k=>$name)
                    <option value="{{ $k }}" @selected($value('status','active')===$k)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
    @else
        <input type="hidden" name="status" value="active">
        @foreach(['category'=>'Tipo','severity'=>'Gravidade','verification'=>'Confirmação'] as $field=>$label)
            <label>{{ $label }} *
                <select name="{{ $field }}" required>
                    @foreach($conditionsService::LABELS[$field] as $k=>$name)
                        <option value="{{ $k }}" @selected($value($field,'unknown')===$k)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <label class="pc-wide">Reação relatada
            <textarea name="reaction" rows="2" maxlength="10000">{{ $value('reaction') }}</textarea>
        </label>
    @endif
    <label>Início (se conhecido)
        <input name="onset_date" type="date" max="{{ now()->toDateString() }}" value="{{ $value('onset_date') }}">
    </label>
    <label class="pc-wide">Observações
        <textarea name="notes" rows="2" maxlength="10000">{{ $value('notes') }}</textarea>
    </label>
</div>
