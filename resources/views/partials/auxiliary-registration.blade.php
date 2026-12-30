@php
    $isLocation = $kind === 'service-locations';
    $editing = $record !== null;
    $scope = $scope ?? [];
    $singular = $isLocation ? 'local' : 'especialidade';
    $plural = $isLocation ? 'locais de atendimento' : 'especialidades';
    $routeKey = $isLocation ? 'serviceLocation' : 'specialty';
    $back = route($kind.'.index', $scope);
    $action = $editing ? route($kind.'.update', [$routeKey => $record] + $scope) : route($kind.'.store', $scope);
@endphp
<div id="aux-registration">
    <div class="aux-heading">
        <div>
            <a href="{{ $back }}">← Voltar para {{ $plural }}</a>
            <h1>{{ $editing ? 'Editar '.$singular : 'Cadastrar '.$singular }}</h1>
        </div>
        @if($editing)
            <span class="aux-state" data-active="{{ $record->active ? '1' : '0' }}">{{ $record->active ? ($isLocation ? 'Ativo' : 'Ativa') : ($isLocation ? 'Inativo' : 'Inativa') }}</span>
        @endif
    </div>
    @if($errors->any())
        <div class="aux-alert" role="alert">
            <strong>Verifique os dados informados.</strong>
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <form method="POST" action="{{ $action }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <div class="aux-tabs"><span>Identificação</span></div>
        @if($isLocation)
            <div class="aux-unit"><strong>{{ $unit->name }}</strong><span>{{ $unit->network->name }}</span></div>
        @endif
        <div class="aux-fields">
            <div class="{{ $isLocation ? 'aux-half' : 'aux-wide' }}">
                <label for="name">Nome {{ $isLocation ? 'do local' : 'da especialidade' }} *</label>
                <input id="name" name="name" maxlength="255" required value="{{ old('name', $record?->name) }}" placeholder="{{ $isLocation ? 'Ex.: Consultório 01' : 'Ex.: Cardiologia' }}" @error('name') aria-invalid="true" @enderror>
                @error('name')<p class="aux-error">{{ $message }}</p>@enderror
            </div>
            @if($isLocation)
                <div>
                    <label for="type">Tipo *</label>
                    <select id="type" name="type" required @error('type') aria-invalid="true" @enderror>
                        <option value="">Selecione</option>
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', $record?->type) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')<p class="aux-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label for="code">Código</label>
                <input id="code" name="code" maxlength="50" value="{{ old('code', $record?->code) }}" placeholder="{{ $isLocation ? 'Ex.: CONS-01' : 'Ex.: CARDIO' }}" @error('code') aria-invalid="true" @enderror>
                @error('code')<p class="aux-error">{{ $message }}</p>@enderror
            </div>
            @if($isLocation)
                <div class="aux-full">
                    <label for="parent_id">Local superior</label>
                    <select id="parent_id" name="parent_id" @error('parent_id') aria-invalid="true" @enderror>
                        <option value="">Nenhum — nível raiz</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}" @selected((string) old('parent_id', $record?->parent_id) === (string) $parent->id)>{{ $types[$parent->type] ?? $parent->type }} — {{ $parent->name }}{{ $parent->code ? ' ['.$parent->code.']' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="aux-hint">Cadastre os níveis superiores primeiro. Ex.: Bloco A → Andar → Consultório.</p>
                    @error('parent_id')<p class="aux-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div class="aux-full">
                <label for="description">Descrição</label>
                <textarea id="description" name="description" rows="3" maxlength="65535" placeholder="Informações adicionais..." @error('description') aria-invalid="true" @enderror>{{ old('description', $record?->description) }}</textarea>
                @error('description')<p class="aux-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="aux-actions">
            <span>* Campo obrigatório</span>
            <a href="{{ $back }}">Cancelar</a>
            <button type="submit">{{ $editing ? 'Salvar alterações' : 'Cadastrar '.$singular }}</button>
        </div>
    </form>
</div>
<style>
#aux-registration{width:100%;min-width:0;color:#0f172a;font-size:14px;line-height:1.45}
#aux-registration .aux-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
#aux-registration h1{font-size:24px;font-weight:600;margin:8px 0 0}
#aux-registration .aux-heading a{color:#047857;font-weight:500}
#aux-registration .aux-state{border-radius:30px;padding:5px 12px;background:#f1f5f9;color:#475569;font-size:12px}
#aux-registration .aux-state[data-active="1"]{background:#ecfdf5;color:#047857}
#aux-registration form{background:white;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 3px #0f172a0d}
#aux-registration .aux-tabs{border-bottom:1px solid #e2e8f0;padding:8px 16px}
#aux-registration .aux-tabs span{display:inline-block;padding:8px 12px;border-radius:8px;background:#ecfdf5;color:#047857;font-weight:600}
#aux-registration .aux-unit{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 20px 0;color:#475569}
#aux-registration .aux-unit strong{color:#047857;font-weight:600}
#aux-registration .aux-fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 16px;padding:18px 20px}
#aux-registration .aux-fields>div{min-width:0}
#aux-registration .aux-half{grid-column:span 2}
#aux-registration .aux-wide{grid-column:span 3}
#aux-registration .aux-full{grid-column:1/-1}
#aux-registration label{display:block;color:#334155;margin-bottom:6px;font-weight:500}
#aux-registration :is(input:not([type=hidden]),select,textarea){box-sizing:border-box;width:100%;min-width:0;border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;background:white;color:#0f172a;font-size:14px}
#aux-registration :is(input:not([type=hidden]),select){height:42px}
#aux-registration textarea{resize:vertical;min-height:72px}
#aux-registration #code{text-transform:uppercase}
#aux-registration :is(input,select,textarea):focus{border-color:#059669;box-shadow:0 0 0 3px #d1fae5;outline:none}
#aux-registration [aria-invalid=true]{border-color:#dc2626!important}
#aux-registration .aux-hint{color:#64748b;font-size:12px;margin-top:5px}
#aux-registration .aux-error{color:#b91c1c;font-size:13px;margin:4px 0}
#aux-registration .aux-alert{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;color:#991b1b;padding:10px 16px;margin-bottom:12px}
#aux-registration .aux-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:10px;background:#f8fafc;border-top:1px solid #e2e8f0;padding:12px 18px;border-radius:0 0 12px 12px}
#aux-registration .aux-actions span{margin-right:auto;font-size:12px;color:#64748b}
#aux-registration .aux-actions :is(a,button){padding:9px 15px;border:1px solid #cbd5e1;border-radius:8px;font-weight:600}
#aux-registration .aux-actions a{background:white;color:#334155}
#aux-registration .aux-actions button{background:#047857;color:white;border-color:#047857}
#aux-registration .aux-actions button:hover{background:#065f46}
#aux-registration :is(a,button):focus-visible{outline:2px solid #059669;outline-offset:2px}
@media(max-height:780px){#aux-registration .aux-fields{padding:12px 18px;gap:10px 16px}#aux-registration .aux-heading{margin-bottom:10px}}
@media(max-width:950px){#aux-registration .aux-fields{grid-template-columns:repeat(2,minmax(0,1fr))}#aux-registration .aux-wide{grid-column:span 1}}
@media(max-width:600px){#aux-registration .aux-fields{grid-template-columns:1fr}#aux-registration :is(.aux-half,.aux-wide){grid-column:1}#aux-registration .aux-actions span{flex-basis:100%}}
</style>
